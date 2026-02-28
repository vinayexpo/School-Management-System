import { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { useAuth } from '@/hooks/useAuth';
import api from '@/lib/api';
import DashboardLayout from '@/components/layouts/DashboardLayout';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Users, GraduationCap, Loader2 } from 'lucide-react';
import { BackButton } from '@/components/ui/back-button';
import { useTeacherSidebar } from '@/hooks/useTeacherSidebar';

interface ClassData {
  id: string;
  name: string;
  section: string;
  academic_year: string;
  studentCount?: number;
}

export default function TeacherClasses() {
  const teacherSidebarItems = useTeacherSidebar();
  const { user, userRole, loading } = useAuth();
  const navigate = useNavigate();
  const [classes, setClasses] = useState<ClassData[]>([]);
  const [loadingData, setLoadingData] = useState(true);

  useEffect(() => {
    if (!loading && (!user || userRole !== 'teacher')) {
      navigate('/auth');
    }
  }, [user, userRole, loading, navigate]);

  useEffect(() => {
    async function fetchClasses() {
      if (!user) return;

      try {
        const teacherResponse = await api.get('/teachers', { params: { user_id: user.id } });
        const teacher = Array.isArray(teacherResponse.data) ? teacherResponse.data[0] : teacherResponse.data;

        if (teacher) {
          // Get classes assigned via teacher_classes junction
          const assignedResponse = await api.get('/teachers/' + teacher.id + '/classes');
          const assignedClasses: ClassData[] = assignedResponse.data || [];

          // Also get classes where this teacher is the class_teacher
          const classTeacherResponse = await api.get('/classes', { params: { class_teacher_id: teacher.id } });
          const classTeacherClasses: ClassData[] = classTeacherResponse.data || [];

          // Combine and deduplicate by id
          const allMap = new Map<string, ClassData>();
          [...assignedClasses, ...classTeacherClasses].forEach(c => allMap.set(c.id, c));
          const allClasses = Array.from(allMap.values());

          // Fetch student counts for each class
          const classesWithCounts = await Promise.all(
            allClasses.map(async (cls) => {
              try {
                const studentsResponse = await api.get('/students', { params: { class_id: cls.id } });
                const students = studentsResponse.data;
                return { ...cls, studentCount: Array.isArray(students) ? students.length : 0 };
              } catch {
                return { ...cls, studentCount: 0 };
              }
            })
          );
          setClasses(classesWithCounts);
        }
      } catch (error) {
        console.error('Error fetching classes:', error);
      } finally {
        setLoadingData(false);
      }
    }

    fetchClasses();
  }, [user]);

  if (loading) {
    return (
      <div className="min-h-screen flex items-center justify-center">
        <Loader2 className="h-8 w-8 animate-spin text-primary" />
      </div>
    );
  }

  return (
    <DashboardLayout sidebarItems={teacherSidebarItems} roleColor="teacher">
      <div className="space-y-6 animate-fade-in">
        <BackButton to="/teacher" />
        <div className="flex items-center justify-between">
          <h1 className="font-display text-2xl font-bold">My Classes</h1>
        </div>

        {loadingData ? (
          <div className="flex justify-center py-12">
            <Loader2 className="h-8 w-8 animate-spin text-primary" />
          </div>
        ) : classes.length === 0 ? (
          <Card>
            <CardContent className="py-12 text-center">
              <GraduationCap className="h-12 w-12 mx-auto text-muted-foreground mb-4" />
              <p className="text-muted-foreground">No classes assigned yet.</p>
            </CardContent>
          </Card>
        ) : (
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            {classes.map((cls) => (
              <Card key={cls.id} className="card-elevated hover:shadow-lg transition-shadow cursor-pointer"
                onClick={() => navigate(`/teacher/students?class=${cls.id}`)}>
                <CardHeader>
                  <CardTitle className="flex items-center justify-between">
                    <span>{cls.name} - {cls.section}</span>
                    <Badge variant="secondary">{cls.academic_year}</Badge>
                  </CardTitle>
                </CardHeader>
                <CardContent>
                  <div className="flex items-center gap-2 text-muted-foreground">
                    <Users className="h-4 w-4" />
                    <span>{cls.studentCount} Students</span>
                  </div>
                </CardContent>
              </Card>
            ))}
          </div>
        )}
      </div>
    </DashboardLayout>
  );
}
