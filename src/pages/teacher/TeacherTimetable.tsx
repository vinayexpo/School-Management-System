import { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { useAuth } from '@/hooks/useAuth';
import api from '@/lib/api';
import DashboardLayout from '@/components/layouts/DashboardLayout';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Loader2, Calendar, Clock, User, FileText, Table } from 'lucide-react';
import { downloadTimetableAsCSV, downloadTimetableAsPDF } from '@/utils/timetableDownload';
import { useTeacherSidebar } from '@/hooks/useTeacherSidebar';

interface TimetableEntry {
  id: string;
  day_of_week: string;
  period_number: number;
  start_time: string;
  end_time: string;
  teacher_id: string | null;
  subjects: { name: string } | null;
  teacherName?: string;
  className?: string;
}

interface ClassOption {
  id: string;
  name: string;
  section: string;
}

const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

export default function TeacherTimetable() {
  const teacherSidebarItems = useTeacherSidebar();
  const { user, userRole, loading } = useAuth();
  const navigate = useNavigate();
  const [timetable, setTimetable] = useState<TimetableEntry[]>([]);
  const [mySchedule, setMySchedule] = useState<TimetableEntry[]>([]);
  const [classes, setClasses] = useState<ClassOption[]>([]);
  const [selectedClass, setSelectedClass] = useState<string>('');
  const [teacherName, setTeacherName] = useState<string>('');
  const [loadingData, setLoadingData] = useState(true);
  const [activeTab, setActiveTab] = useState('my-schedule');

  useEffect(() => {
    if (!loading && (!user || userRole !== 'teacher')) {
      navigate('/auth');
    }
  }, [user, userRole, loading, navigate]);

  useEffect(() => {
    fetchInitialData();
  }, [user]);

  useEffect(() => {
    if (selectedClass) {
      fetchClassTimetable(selectedClass);
    }
  }, [selectedClass]);

  async function fetchInitialData() {
    if (!user) return;
    setLoadingData(true);

    try {
      // Get teacher record and profile name
      const [teacherResponse, meResponse] = await Promise.all([
        api.get('/teachers', { params: { user_id: user.id } }),
        api.get('/auth/me'),
      ]);

      const teacherData = Array.isArray(teacherResponse.data) ? teacherResponse.data[0] : teacherResponse.data;
      const profile = meResponse.data;
      if (profile?.full_name) {
        setTeacherName(profile.full_name);
      }

      if (teacherData) {
        // Fetch teacher's own schedule
        const myTimetableResponse = await api.get('/timetable', {
          params: { teacher_id: teacherData.id, is_published: true },
        });

        if (myTimetableResponse.data) {
          setMySchedule(myTimetableResponse.data.map((t: any) => ({
            ...t,
            className: t.classes ? `${t.classes.name}-${t.classes.section}` : '',
          })) as TimetableEntry[]);
        }
      }

      // Fetch all classes
      const classesResponse = await api.get('/classes');
      if (classesResponse.data) {
        setClasses(classesResponse.data);
        if (classesResponse.data.length > 0) {
          setSelectedClass(classesResponse.data[0].id);
        }
      }
    } catch (error) {
      console.error('Error fetching timetable data:', error);
    } finally {
      setLoadingData(false);
    }
  }

  async function fetchClassTimetable(classId: string) {
    try {
      const response = await api.get('/timetable', {
        params: { class_id: classId, is_published: true },
      });

      if (response.data) {
        setTimetable(response.data as TimetableEntry[]);
      }
    } catch (error) {
      console.error('Error fetching class timetable:', error);
    }
  }

  if (loading || loadingData) {
    return (
      <div className="min-h-screen flex items-center justify-center">
        <Loader2 className="h-8 w-8 animate-spin text-primary" />
      </div>
    );
  }

  const groupedByDay = (entries: TimetableEntry[]) => {
    return DAYS.reduce((acc, day) => {
      acc[day] = entries.filter(t => t.day_of_week === day).sort((a, b) => a.period_number - b.period_number);
      return acc;
    }, {} as Record<string, TimetableEntry[]>);
  };

  const selectedClassName = classes.find(c => c.id === selectedClass);

  const handleDownloadMyScheduleCSV = () => {
    downloadTimetableAsCSV(mySchedule, `${teacherName}_Schedule`, false, true);
  };

  const handleDownloadMySchedulePDF = () => {
    downloadTimetableAsPDF(mySchedule, `${teacherName}'s Schedule`, false, true);
  };

  const handleDownloadClassCSV = () => {
    if (selectedClassName) {
      downloadTimetableAsCSV(timetable, `Class_${selectedClassName.name}-${selectedClassName.section}`, true);
    }
  };

  const handleDownloadClassPDF = () => {
    if (selectedClassName) {
      downloadTimetableAsPDF(timetable, `Class ${selectedClassName.name}-${selectedClassName.section}`, true);
    }
  };

  return (
    <DashboardLayout sidebarItems={teacherSidebarItems} roleColor="teacher">
      <div className="space-y-6 animate-fade-in">
        <div>
          <h1 className="font-display text-2xl font-bold">Timetable</h1>
          <p className="text-muted-foreground">View your schedule and class timetables</p>
        </div>

        <Tabs value={activeTab} onValueChange={setActiveTab}>
          <TabsList className="w-full sm:w-auto grid grid-cols-2 sm:flex">
            <TabsTrigger value="my-schedule" className="text-xs sm:text-sm">My Schedule</TabsTrigger>
            <TabsTrigger value="class-timetable" className="text-xs sm:text-sm">Class Timetables</TabsTrigger>
          </TabsList>

          <TabsContent value="my-schedule" className="mt-4 sm:mt-6">
            {mySchedule.length > 0 && (
              <div className="flex justify-end mb-3 sm:mb-4">
                <div className="flex gap-2">
                  <Button variant="outline" size="sm" onClick={handleDownloadMyScheduleCSV} className="text-xs sm:text-sm">
                    <Table className="h-3.5 w-3.5 sm:h-4 sm:w-4 mr-1 sm:mr-2" />
                    CSV
                  </Button>
                  <Button variant="outline" size="sm" onClick={handleDownloadMySchedulePDF} className="text-xs sm:text-sm">
                    <FileText className="h-3.5 w-3.5 sm:h-4 sm:w-4 mr-1 sm:mr-2" />
                    PDF
                  </Button>
                </div>
              </div>
            )}

            {mySchedule.length === 0 ? (
              <Card className="card-elevated">
                <CardContent className="py-12 text-center">
                  <Calendar className="h-12 w-12 mx-auto text-muted-foreground mb-4" />
                  <p className="text-muted-foreground">No classes assigned to you yet.</p>
                  <p className="text-sm text-muted-foreground mt-1">Contact admin to assign your schedule.</p>
                </CardContent>
              </Card>
            ) : (
              <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                {DAYS.map((day) => {
                  const dayEntries = groupedByDay(mySchedule)[day];
                  return (
                    <Card key={day} className="card-elevated">
                      <CardHeader className="pb-3">
                        <CardTitle className="font-display text-lg flex items-center gap-2">
                          <Calendar className="h-4 w-4 text-primary" />
                          {day}
                        </CardTitle>
                      </CardHeader>
                      <CardContent>
                        {dayEntries.length === 0 ? (
                          <p className="text-sm text-muted-foreground text-center py-4">No classes</p>
                        ) : (
                          <div className="space-y-2">
                            {dayEntries.map((entry: any) => (
                              <div key={entry.id} className="flex items-center gap-3 p-2 rounded-lg bg-muted/50">
                                <div className="w-8 h-8 rounded-full bg-primary/10 flex items-center justify-center text-xs font-bold text-primary">
                                  {entry.period_number}
                                </div>
                                <div className="flex-1">
                                  <p className="font-medium text-sm">{entry.subjects?.name || 'Free Period'}</p>
                                  <p className="text-xs text-muted-foreground">
                                    {entry.className}
                                  </p>
                                  <p className="text-xs text-muted-foreground flex items-center gap-1">
                                    <Clock className="h-3 w-3" />
                                    {entry.start_time?.slice(0, 5)} - {entry.end_time?.slice(0, 5)}
                                  </p>
                                </div>
                              </div>
                            ))}
                          </div>
                        )}
                      </CardContent>
                    </Card>
                  );
                })}
              </div>
            )}
          </TabsContent>

          <TabsContent value="class-timetable" className="mt-4 sm:mt-6 space-y-4">
            <div className="flex flex-col gap-3 sm:gap-4">
              <div className="flex flex-col sm:flex-row sm:items-center gap-3 sm:gap-4 sm:justify-between">
                <Select value={selectedClass} onValueChange={setSelectedClass}>
                  <SelectTrigger className="w-full sm:w-64">
                    <SelectValue placeholder="Select class" />
                  </SelectTrigger>
                  <SelectContent>
                    {classes.map(c => (
                      <SelectItem key={c.id} value={c.id}>
                        {c.name} - {c.section}
                      </SelectItem>
                    ))}
                  </SelectContent>
                </Select>

                {timetable.length > 0 && (
                  <div className="flex gap-2 self-end sm:self-auto">
                    <Button variant="outline" size="sm" onClick={handleDownloadClassCSV} className="text-xs sm:text-sm">
                      <Table className="h-3.5 w-3.5 sm:h-4 sm:w-4 mr-1 sm:mr-2" />
                      CSV
                    </Button>
                    <Button variant="outline" size="sm" onClick={handleDownloadClassPDF} className="text-xs sm:text-sm">
                      <FileText className="h-3.5 w-3.5 sm:h-4 sm:w-4 mr-1 sm:mr-2" />
                      PDF
                    </Button>
                  </div>
                )}
              </div>
              {selectedClassName && (
                <span className="text-xs sm:text-sm text-muted-foreground">
                  Viewing: {selectedClassName.name} - {selectedClassName.section}
                </span>
              )}
            </div>

            {timetable.length === 0 ? (
              <Card className="card-elevated">
                <CardContent className="py-12 text-center">
                  <Calendar className="h-12 w-12 mx-auto text-muted-foreground mb-4" />
                  <p className="text-muted-foreground">No timetable published for this class.</p>
                </CardContent>
              </Card>
            ) : (
              <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                {DAYS.map((day) => {
                  const dayEntries = groupedByDay(timetable)[day];
                  return (
                    <Card key={day} className="card-elevated">
                      <CardHeader className="pb-3">
                        <CardTitle className="font-display text-lg flex items-center gap-2">
                          <Calendar className="h-4 w-4 text-primary" />
                          {day}
                        </CardTitle>
                      </CardHeader>
                      <CardContent>
                        {dayEntries.length === 0 ? (
                          <p className="text-sm text-muted-foreground text-center py-4">No classes</p>
                        ) : (
                          <div className="space-y-2">
                            {dayEntries.map((entry) => (
                              <div key={entry.id} className="flex items-center gap-3 p-2 rounded-lg bg-muted/50">
                                <div className="w-8 h-8 rounded-full bg-primary/10 flex items-center justify-center text-xs font-bold text-primary">
                                  {entry.period_number}
                                </div>
                                <div className="flex-1">
                                  <p className="font-medium text-sm">{entry.subjects?.name || 'Free Period'}</p>
                                  {entry.teacherName && (
                                    <p className="text-xs text-muted-foreground flex items-center gap-1">
                                      <User className="h-3 w-3" />
                                      {entry.teacherName}
                                    </p>
                                  )}
                                  <p className="text-xs text-muted-foreground flex items-center gap-1">
                                    <Clock className="h-3 w-3" />
                                    {entry.start_time?.slice(0, 5)} - {entry.end_time?.slice(0, 5)}
                                  </p>
                                </div>
                              </div>
                            ))}
                          </div>
                        )}
                      </CardContent>
                    </Card>
                  );
                })}
              </div>
            )}
          </TabsContent>
        </Tabs>
      </div>
    </DashboardLayout>
  );
}
