import { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { useAuth } from '@/hooks/useAuth';
import api from '@/lib/api';
import DashboardLayout from '@/components/layouts/DashboardLayout';
import { Loader2 } from 'lucide-react';
import { parentSidebarItems } from '@/config/parentSidebar';
import { format, startOfMonth, endOfMonth, subMonths } from 'date-fns';
import { BackButton } from '@/components/ui/back-button';
import AttendanceCalendar from '@/components/attendance/AttendanceCalendar';

interface AttendanceRecord {
  id: string;
  date: string;
  status: string;
  session: string | null;
  reason: string | null;
}

export default function ParentAttendance() {
  const { user, userRole, loading } = useAuth();
  const navigate = useNavigate();
  const [attendance, setAttendance] = useState<AttendanceRecord[]>([]);
  const [childName, setChildName] = useState('');
  const [childClass, setChildClass] = useState('');
  const [admissionNo, setAdmissionNo] = useState('');
  const [studentId, setStudentId] = useState<string | null>(null);
  const [loadingData, setLoadingData] = useState(true);

  useEffect(() => {
    if (!loading && (!user || userRole !== 'parent')) {
      navigate('/auth');
    }
  }, [user, userRole, loading, navigate]);

  useEffect(() => {
    async function fetchChild() {
      if (!user) return;
      try {
        const parentResponse = await api.get('/parents', { params: { user_id: user.id } });
        const parentData = Array.isArray(parentResponse.data) ? parentResponse.data[0] : parentResponse.data;

        if (parentData) {
          const linksResponse = await api.get('/parents/' + parentData.id + '/students');
          const links = linksResponse.data;

          if (links && links.length > 0) {
            const firstLink = links[0];
            const sid = firstLink.student_id || firstLink.id;
            setStudentId(sid);

            // Fetch student details
            const studentResponse = await api.get('/students/' + sid);
            const student = studentResponse.data;
            setChildName(student?.full_name || '');
            setAdmissionNo(student?.admission_number || '');

            if (student?.class_id) {
              const classResponse = await api.get('/classes/' + student.class_id);
              const cls = classResponse.data;
              setChildClass(cls ? `${cls.name}-${cls.section}` : '');
            }
          }
        }
      } catch (error) {
        console.error('Error fetching child:', error);
      }
    }
    fetchChild();
  }, [user]);

  useEffect(() => {
    if (studentId) fetchAttendance(new Date());
  }, [studentId]);

  // Polling for realtime updates every 5 seconds
  useEffect(() => {
    if (!studentId) return;
    const interval = setInterval(() => {
      fetchAttendance(new Date(), true);
    }, 5000);
    return () => clearInterval(interval);
  }, [studentId]);

  const fetchAttendance = async (month: Date, isBackground = false) => {
    if (!studentId) return;
    if (!isBackground) setLoadingData(true);
    const sixMonthsAgo = format(subMonths(startOfMonth(month), 5), 'yyyy-MM-dd');
    const monthEnd = format(endOfMonth(month), 'yyyy-MM-dd');

    try {
      const response = await api.get('/attendance', {
        params: {
          student_id: studentId,
          date_from: sixMonthsAgo,
          date_to: monthEnd,
        },
      });
      if (response.data) setAttendance(response.data);
    } catch (error) {
      console.error('Error fetching attendance:', error);
    }
    if (!isBackground) setLoadingData(false);
  };

  if (loading) {
    return <div className="min-h-screen flex items-center justify-center"><Loader2 className="h-8 w-8 animate-spin text-primary" /></div>;
  }

  const isLoadingContent = loadingData && attendance.length === 0;

  return (
    <DashboardLayout sidebarItems={parentSidebarItems} roleColor="parent">
      {isLoadingContent ? (
        <div className="flex items-center justify-center py-20"><Loader2 className="h-8 w-8 animate-spin text-primary" /></div>
      ) : (
      <div className="space-y-6 animate-fade-in">
        <BackButton to="/parent" />
        <div className="flex flex-col gap-1">
          <h1 className="font-display text-2xl font-bold">Attendance</h1>
          <p className="text-muted-foreground text-sm">{childName}'s attendance calendar — Click any day for details</p>
        </div>

        <AttendanceCalendar
          attendance={attendance}
          childName={childName}
          className={childClass}
          admissionNumber={admissionNo}
          onMonthChange={(month) => fetchAttendance(month)}
        />
      </div>
      )}
    </DashboardLayout>
  );
}
