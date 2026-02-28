import { useState, useEffect, useRef } from 'react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { ScrollArea } from '@/components/ui/scroll-area';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import api from '@/lib/api';
import { toast } from 'sonner';
import { Send, Loader2, MessageCircle, Check, CheckCheck, Plus, Crown, UserCheck, ArrowLeft } from 'lucide-react';
import { format } from 'date-fns';
import { useIsMobile } from '@/hooks/use-mobile';

interface Message {
  id: string;
  sender_id: string;
  recipient_id: string;
  student_id: string | null;
  content: string;
  is_read: boolean;
  created_at: string;
  attachment_url?: string | null;
  attachment_type?: string | null;
}

interface Contact {
  id: string;
  name: string;
  role: 'teacher' | 'parent' | 'admin';
  roleLabel?: string;
  avatar?: string;
  lastMessage?: string;
  lastMessageTime?: string;
  unreadCount?: number;
  studentId?: string;
  studentName?: string;
}

interface ClassOption {
  id: string;
  name: string;
  section: string;
}

interface StudentOption {
  id: string;
  full_name: string;
  parentUserId?: string;
  parentName?: string;
}

interface TeacherOption {
  id: string;
  userId: string;
  name: string;
  teacherId: string;
}

interface Props {
  currentUserId: string;
  currentUserRole: 'teacher' | 'parent' | 'admin';
  studentId?: string;
}

export default function MessagingInterface({ currentUserId, currentUserRole, studentId }: Props) {
  const [contacts, setContacts] = useState<Contact[]>([]);
  const [selectedContact, setSelectedContact] = useState<Contact | null>(null);
  const [messages, setMessages] = useState<Message[]>([]);
  const [newMessage, setNewMessage] = useState('');
  const [loading, setLoading] = useState(true);
  const [sending, setSending] = useState(false);
  const messagesEndRef = useRef<HTMLDivElement>(null);
  const isMobile = useIsMobile();

  // Class/Student selection for teachers and admins
  const [showNewMessage, setShowNewMessage] = useState(false);
  const [messageType, setMessageType] = useState<'parent' | 'teacher' | 'admin'>('parent');
  const [classes, setClasses] = useState<ClassOption[]>([]);
  const [selectedClassId, setSelectedClassId] = useState<string>('');
  const [students, setStudents] = useState<StudentOption[]>([]);
  const [selectedStudentId, setSelectedStudentId] = useState<string>('');
  const [loadingStudents, setLoadingStudents] = useState(false);

  // Teacher selection for admin
  const [teachers, setTeachers] = useState<TeacherOption[]>([]);
  const [selectedTeacherId, setSelectedTeacherId] = useState<string>('');
  const [loadingTeachers, setLoadingTeachers] = useState(false);

  // Admin info for teacher messaging
  const [adminUser, setAdminUser] = useState<{ userId: string; name: string; avatar?: string } | null>(null);

  // Polling interval ref
  const pollingIntervalRef = useRef<ReturnType<typeof setInterval> | null>(null);

  // Load contacts based on role
  useEffect(() => {
    loadContacts();
    if (currentUserRole === 'teacher' || currentUserRole === 'admin' || currentUserRole === 'parent') {
      loadClasses();
    }
    if (currentUserRole === 'admin' || currentUserRole === 'parent') {
      loadTeachers();
    }
    if (currentUserRole === 'teacher') {
      loadAdminUser();
    }
    if (currentUserRole === 'parent') {
      loadAdminUser();
    }
  }, [currentUserId, currentUserRole]);

  // Load students when class is selected
  useEffect(() => {
    if (selectedClassId) {
      loadStudentsForClass(selectedClassId);
    } else {
      setStudents([]);
      setSelectedStudentId('');
    }
  }, [selectedClassId]);

  // Set up polling for new messages (replaces realtime subscription)
  useEffect(() => {
    // Clear any existing interval
    if (pollingIntervalRef.current) {
      clearInterval(pollingIntervalRef.current);
    }

    // Poll every 5 seconds
    pollingIntervalRef.current = setInterval(() => {
      loadContacts();
      if (selectedContact) {
        refreshMessages(selectedContact);
      }
    }, 5000);

    return () => {
      if (pollingIntervalRef.current) {
        clearInterval(pollingIntervalRef.current);
      }
    };
  }, [currentUserId, selectedContact]);

  // Scroll to bottom when new messages arrive
  useEffect(() => {
    messagesEndRef.current?.scrollIntoView({ behavior: 'smooth' });
  }, [messages]);

  const refreshMessages = async (contact: Contact) => {
    try {
      const { data } = await api.get('/messages', {
        params: {
          contact_id: contact.id,
          student_id: contact.studentId || undefined,
        }
      });
      if (data) {
        setMessages(data);
      }
    } catch (error) {
      // Silent refresh - don't show error on polling
    }
  };

  const loadClasses = async () => {
    try {
      if (currentUserRole === 'admin') {
        const { data } = await api.get('/classes');
        if (data) setClasses(data);
      } else {
        const { data: teacher } = await api.get('/teachers/by-user/' + currentUserId);

        if (teacher) {
          const { data: teacherClasses } = await api.get('/teacher-classes', {
            params: { teacher_id: teacher.id }
          });

          const { data: classTeacherClasses } = await api.get('/classes', {
            params: { class_teacher_id: teacher.id }
          });

          const classMap = new Map<string, ClassOption>();

          if (teacherClasses) {
            teacherClasses.forEach((tc: any) => {
              const cls = tc.classes;
              if (cls) classMap.set(cls.id, cls);
            });
          }

          if (classTeacherClasses) {
            classTeacherClasses.forEach((cls: any) => {
              classMap.set(cls.id, cls);
            });
          }

          setClasses(Array.from(classMap.values()));
        }
      }
    } catch (error) {
      console.error('Error loading classes:', error);
    }
  };

  const loadTeachers = async () => {
    setLoadingTeachers(true);
    try {
      const { data: teachersData } = await api.get('/teachers', {
        params: { status: 'active' }
      });

      if (teachersData) {
        const teachersList: TeacherOption[] = teachersData
          .filter((teacher: any) => teacher.user_id !== currentUserId)
          .map((teacher: any) => ({
            id: teacher.id,
            userId: teacher.user_id,
            name: teacher.profile?.full_name || teacher.full_name || 'Teacher',
            teacherId: teacher.teacher_id
          }));
        setTeachers(teachersList);
      }
    } catch (error) {
      console.error('Error loading teachers:', error);
    } finally {
      setLoadingTeachers(false);
    }
  };

  const loadAdminUser = async () => {
    try {
      const { data } = await api.get('/admin-user');

      if (data) {
        setAdminUser({
          userId: data.user_id || data.id,
          name: data.full_name || data.name || 'Admin',
          avatar: data.photo_url || data.avatar || undefined,
        });
      }
    } catch (error) {
      console.error('Error loading admin user:', error);
    }
  };

  const loadStudentsForClass = async (classId: string) => {
    setLoadingStudents(true);
    try {
      const { data: studentsData } = await api.get('/students', {
        params: { class_id: classId }
      });

      if (studentsData) {
        const studentsWithParents: StudentOption[] = studentsData.map((student: any) => ({
          id: student.id,
          full_name: student.full_name,
          parentUserId: student.parent_user_id || student.parentUserId,
          parentName: student.parent_name || student.parentName || ''
        }));

        setStudents(studentsWithParents);
      }
    } catch (error) {
      console.error('Error loading students:', error);
    } finally {
      setLoadingStudents(false);
    }
  };

  const startNewConversation = () => {
    if (messageType === 'teacher') {
      startTeacherConversation();
    } else if (messageType === 'admin') {
      startAdminConversation();
    } else {
      startParentConversation();
    }
  };

  const startAdminConversation = () => {
    if (!adminUser) {
      toast.error('No admin found');
      return;
    }

    const newContact: Contact = {
      id: adminUser.userId,
      name: adminUser.name,
      role: 'admin',
      roleLabel: 'Principal',
      avatar: adminUser.avatar,
    };

    setSelectedContact(newContact);
    setMessages([]);
    setShowNewMessage(false);
    setMessageType('parent');

    loadMessages(newContact);

    if (!contacts.find(c => c.id === newContact.id)) {
      setContacts(prev => [newContact, ...prev]);
    }
  };

  const startParentConversation = () => {
    const student = students.find(s => s.id === selectedStudentId);
    if (!student || !student.parentUserId) {
      toast.error('No parent linked to this student');
      return;
    }

    const newContact: Contact = {
      id: student.parentUserId,
      name: student.parentName || `Parent of ${student.full_name}`,
      role: 'parent',
      studentId: student.id,
      studentName: student.full_name
    };

    setSelectedContact(newContact);
    setMessages([]);
    setShowNewMessage(false);
    setSelectedClassId('');
    setSelectedStudentId('');

    // Add to contacts if not already there
    if (!contacts.find(c => c.id === newContact.id && c.studentId === newContact.studentId)) {
      setContacts(prev => [newContact, ...prev]);
    }
  };

  const startTeacherConversation = () => {
    const teacher = teachers.find(t => t.id === selectedTeacherId);
    if (!teacher) {
      toast.error('Please select a teacher');
      return;
    }

    const newContact: Contact = {
      id: teacher.userId,
      name: teacher.name,
      role: 'teacher',
      roleLabel: `ID: ${teacher.teacherId}`
    };

    setSelectedContact(newContact);
    setMessages([]);
    setShowNewMessage(false);
    setSelectedTeacherId('');
    setMessageType('parent');

    // Load existing messages with this teacher
    loadMessages(newContact);

    // Add to contacts if not already there
    if (!contacts.find(c => c.id === newContact.id)) {
      setContacts(prev => [newContact, ...prev]);
    }
  };

  const loadContacts = async () => {
    setLoading(true);
    try {
      const { data } = await api.get('/messages/contacts');
      if (data) setContacts(data);
    } catch (error) {
      console.error('Error loading contacts:', error);
    } finally {
      setLoading(false);
    }
  };

  const loadMessages = async (contact: Contact) => {
    setSelectedContact(contact);
    setShowNewMessage(false);

    try {
      const { data } = await api.get('/messages', {
        params: {
          contact_id: contact.id,
          student_id: contact.studentId || undefined,
        }
      });

      if (data) {
        setMessages(data);
        const unreadIds = data
          .filter((m: Message) => m.recipient_id === currentUserId && !m.is_read)
          .map((m: Message) => m.id);

        if (unreadIds.length > 0) {
          await api.post('/messages/mark-read', { message_ids: unreadIds });
        }
      }
    } catch (error) {
      console.error('Error loading messages:', error);
    }
  };

  const sendMessage = async () => {
    if (!newMessage.trim() || !selectedContact) return;

    setSending(true);
    try {
      const { data: sentMessage } = await api.post('/messages', {
        recipient_id: selectedContact.id,
        student_id: selectedContact.studentId || null,
        content: newMessage.trim(),
      });

      const optimisticMessage: Message = sentMessage || {
        id: Date.now().toString(),
        sender_id: currentUserId,
        recipient_id: selectedContact.id,
        student_id: selectedContact.studentId || null,
        content: newMessage.trim(),
        is_read: false,
        created_at: new Date().toISOString(),
      };
      setMessages(prev => [...prev, optimisticMessage]);
      setNewMessage('');
    } catch (error) {
      console.error('Error sending message:', error);
      toast.error('Failed to send message');
    } finally {
      setSending(false);
    }
  };

  const getRoleIcon = (contact: Contact) => {
    if (contact.roleLabel === 'Principal' || contact.role === 'admin') {
      return <Crown className="h-3 w-3 text-amber-500" />;
    }
    if (contact.roleLabel === 'Class Teacher') {
      return <UserCheck className="h-3 w-3 text-primary" />;
    }
    return null;
  };

  if (loading) {
    return (
      <div className="flex items-center justify-center py-12">
        <Loader2 className="h-8 w-8 animate-spin text-primary" />
      </div>
    );
  }

  return (
    <div className="grid grid-cols-1 md:grid-cols-3 gap-4 h-[calc(100vh-220px)] md:h-[600px]">
      {/* Contacts List - hidden on mobile when a contact is selected */}
      <Card className={`md:col-span-1 ${isMobile && selectedContact ? 'hidden' : ''}`}>
        <CardHeader className="py-3">
          <div className="flex items-center justify-between">
            <CardTitle className="text-base flex items-center gap-2">
              <MessageCircle className="h-4 w-4 text-primary" />
              Conversations
            </CardTitle>
            {(currentUserRole === 'teacher' || currentUserRole === 'admin' || currentUserRole === 'parent') && (
              <Button
                variant="ghost"
                size="sm"
                onClick={() => setShowNewMessage(!showNewMessage)}
              >
                <Plus className="h-4 w-4" />
              </Button>
            )}
          </div>
        </CardHeader>
        <CardContent className="p-0">
          {/* New Message Picker for Teachers/Admins */}
          {showNewMessage && (currentUserRole === 'teacher' || currentUserRole === 'admin') && (
            <div className="p-3 border-b space-y-3 bg-muted/30">
              {/* Role-based message type toggle */}
              {(currentUserRole === 'admin' || currentUserRole === 'teacher') && (
                <div className="flex gap-1 p-1 bg-muted rounded-lg">
                  <Button
                    size="sm"
                    variant={messageType === 'parent' ? 'default' : 'ghost'}
                    className="flex-1 h-7 text-xs"
                    onClick={() => {
                      setMessageType('parent');
                      setSelectedTeacherId('');
                    }}
                  >
                    Parent
                  </Button>
                  {currentUserRole === 'admin' && (
                    <Button
                      size="sm"
                      variant={messageType === 'teacher' ? 'default' : 'ghost'}
                      className="flex-1 h-7 text-xs"
                      onClick={() => {
                        setMessageType('teacher');
                        setSelectedClassId('');
                        setSelectedStudentId('');
                      }}
                    >
                      Teacher
                    </Button>
                  )}
                  {currentUserRole === 'teacher' && (
                    <Button
                      size="sm"
                      variant={messageType === 'admin' ? 'default' : 'ghost'}
                      className="flex-1 h-7 text-xs"
                      onClick={() => {
                        setMessageType('admin');
                        setSelectedClassId('');
                        setSelectedStudentId('');
                      }}
                    >
                      Admin
                    </Button>
                  )}
                </div>
              )}

              {/* Admin message for teacher */}
              {currentUserRole === 'teacher' && messageType === 'admin' && (
                <Button
                  size="sm"
                  className="w-full"
                  onClick={startNewConversation}
                  disabled={!adminUser}
                >
                  {adminUser ? `Message ${adminUser.name}` : 'No admin available'}
                </Button>
              )}

              {/* Teacher selection for admin */}
              {currentUserRole === 'admin' && messageType === 'teacher' && (
                <>
                  <Select
                    value={selectedTeacherId}
                    onValueChange={setSelectedTeacherId}
                    disabled={loadingTeachers}
                  >
                    <SelectTrigger className="h-9">
                      <SelectValue placeholder={loadingTeachers ? "Loading..." : "Select Teacher"} />
                    </SelectTrigger>
                    <SelectContent>
                      {teachers.map(t => (
                        <SelectItem key={t.id} value={t.id}>
                          {t.name} ({t.teacherId})
                        </SelectItem>
                      ))}
                    </SelectContent>
                  </Select>

                  {selectedTeacherId && (
                    <Button
                      size="sm"
                      className="w-full"
                      onClick={startNewConversation}
                    >
                      Message Teacher
                    </Button>
                  )}
                </>
              )}

              {/* Class/Student selection for parent messaging */}
              {((currentUserRole === 'teacher' && messageType === 'parent') || (currentUserRole === 'admin' && messageType === 'parent')) && (
                <>
                  <Select value={selectedClassId} onValueChange={setSelectedClassId}>
                    <SelectTrigger className="h-9">
                      <SelectValue placeholder="Select Class" />
                    </SelectTrigger>
                    <SelectContent>
                      {classes.map(c => (
                        <SelectItem key={c.id} value={c.id}>
                          {c.name} - {c.section}
                        </SelectItem>
                      ))}
                    </SelectContent>
                  </Select>

                  {selectedClassId && (
                    <Select
                      value={selectedStudentId}
                      onValueChange={setSelectedStudentId}
                      disabled={loadingStudents}
                    >
                      <SelectTrigger className="h-9">
                        <SelectValue placeholder={loadingStudents ? "Loading..." : "Select Student"} />
                      </SelectTrigger>
                      <SelectContent>
                        {students.map(s => (
                          <SelectItem key={s.id} value={s.id} disabled={!s.parentUserId}>
                            {s.full_name} {!s.parentUserId && "(No parent linked)"}
                          </SelectItem>
                        ))}
                      </SelectContent>
                    </Select>
                  )}

                  {selectedStudentId && (
                    <Button
                      size="sm"
                      className="w-full"
                      onClick={startNewConversation}
                    >
                      Message Parent
                    </Button>
                  )}
                </>
              )}
            </div>
          )}

          {/* New Message Picker for Parents */}
          {showNewMessage && currentUserRole === 'parent' && (
            <div className="p-3 border-b space-y-3 bg-muted/30">
              <div className="flex gap-1 p-1 bg-muted rounded-lg">
                <Button
                  size="sm"
                  variant={messageType === 'teacher' ? 'default' : 'ghost'}
                  className="flex-1 h-7 text-xs"
                  onClick={() => setMessageType('teacher')}
                >
                  Teacher
                </Button>
                <Button
                  size="sm"
                  variant={messageType === 'admin' ? 'default' : 'ghost'}
                  className="flex-1 h-7 text-xs"
                  onClick={() => setMessageType('admin')}
                >
                  Admin
                </Button>
              </div>

              {messageType === 'admin' && (
                <Button
                  size="sm"
                  className="w-full"
                  onClick={() => {
                    if (!adminUser) { toast.error('No admin available'); return; }
                    const newContact: Contact = {
                      id: adminUser.userId,
                      name: adminUser.name,
                      role: 'admin',
                      roleLabel: 'Principal',
                      avatar: adminUser.avatar,
                    };
                    setSelectedContact(newContact);
                    setMessages([]);
                    setShowNewMessage(false);
                    loadMessages(newContact);
                    if (!contacts.find(c => c.id === newContact.id)) {
                      setContacts(prev => [newContact, ...prev]);
                    }
                  }}
                  disabled={!adminUser}
                >
                  {adminUser ? `Message ${adminUser.name}` : 'No admin available'}
                </Button>
              )}

              {messageType === 'teacher' && (
                <>
                  <Select
                    value={selectedTeacherId}
                    onValueChange={setSelectedTeacherId}
                    disabled={loadingTeachers}
                  >
                    <SelectTrigger className="h-9">
                      <SelectValue placeholder={loadingTeachers ? "Loading..." : "Select Teacher"} />
                    </SelectTrigger>
                    <SelectContent>
                      {teachers.map(t => (
                        <SelectItem key={t.id} value={t.id}>
                          {t.name} ({t.teacherId})
                        </SelectItem>
                      ))}
                    </SelectContent>
                  </Select>

                  {selectedTeacherId && (
                    <Button
                      size="sm"
                      className="w-full"
                      onClick={() => {
                        const teacher = teachers.find(t => t.id === selectedTeacherId);
                        if (!teacher) return;
                        const newContact: Contact = {
                          id: teacher.userId,
                          name: teacher.name,
                          role: 'teacher',
                          roleLabel: `ID: ${teacher.teacherId}`,
                        };
                        setSelectedContact(newContact);
                        setMessages([]);
                        setShowNewMessage(false);
                        setSelectedTeacherId('');
                        loadMessages(newContact);
                        if (!contacts.find(c => c.id === newContact.id)) {
                          setContacts(prev => [newContact, ...prev]);
                        }
                      }}
                    >
                      Message Teacher
                    </Button>
                  )}
                </>
              )}
            </div>
          )}

          <ScrollArea className="h-[500px]">
            {contacts.length === 0 ? (
              <div className="p-4 text-center text-muted-foreground">
                <p className="text-sm">No contacts available</p>
                <p className="text-xs mt-1">Use + to start a new conversation</p>
              </div>
            ) : (
              <div className="space-y-1 p-2">
                {contacts.map((contact, index) => (
                  <div
                    key={`${contact.id}-${contact.studentId || index}`}
                    onClick={() => loadMessages(contact)}
                    className={`flex items-center gap-3 p-3 rounded-lg cursor-pointer transition-colors ${
                      selectedContact?.id === contact.id && selectedContact?.studentId === contact.studentId
                        ? 'bg-primary/10'
                        : 'hover:bg-muted/50'
                    }`}
                  >
                    <Avatar className="h-10 w-10">
                      <AvatarImage src={contact.avatar} />
                      <AvatarFallback>
                        {contact.name.split(' ').map(n => n[0]).join('').slice(0, 2)}
                      </AvatarFallback>
                    </Avatar>
                    <div className="flex-1 min-w-0">
                      <div className="flex items-center gap-1">
                        <p className="font-medium text-sm truncate">{contact.name}</p>
                        {getRoleIcon(contact)}
                      </div>
                      <p className="text-xs text-muted-foreground truncate">
                        {contact.roleLabel || (contact.studentName ? `Re: ${contact.studentName}` : contact.role)}
                      </p>
                    </div>
                    {contact.unreadCount && contact.unreadCount > 0 && (
                      <Badge variant="default" className="h-5 w-5 p-0 flex items-center justify-center text-xs">
                        {contact.unreadCount}
                      </Badge>
                    )}
                  </div>
                ))}
              </div>
            )}
          </ScrollArea>
        </CardContent>
      </Card>

      {/* Chat Area */}
      <Card className={`md:col-span-2 flex flex-col ${isMobile && !selectedContact ? 'hidden' : ''}`}>
        {selectedContact ? (
          <>
            <CardHeader className="py-3 border-b">
              <div className="flex items-center gap-3">
                {isMobile && (
                  <Button variant="ghost" size="icon" className="shrink-0 -ml-2" onClick={() => setSelectedContact(null)}>
                    <ArrowLeft className="h-5 w-5" />
                  </Button>
                )}
                <Avatar className="h-10 w-10">
                  <AvatarImage src={selectedContact.avatar} />
                  <AvatarFallback>
                    {selectedContact.name.split(' ').map(n => n[0]).join('').slice(0, 2)}
                  </AvatarFallback>
                </Avatar>
                <div className="min-w-0 flex-1">
                  <div className="flex items-center gap-2">
                    <CardTitle className="text-base truncate">{selectedContact.name}</CardTitle>
                    {getRoleIcon(selectedContact)}
                    {selectedContact.roleLabel && (
                      <Badge variant="secondary" className="text-xs">
                        {selectedContact.roleLabel}
                      </Badge>
                    )}
                  </div>
                  {selectedContact.studentName && (
                    <p className="text-xs text-muted-foreground">
                      Regarding: {selectedContact.studentName}
                    </p>
                  )}
                </div>
              </div>
            </CardHeader>
            <CardContent className="flex-1 p-0 flex flex-col overflow-hidden">
              <ScrollArea className="flex-1 p-4">
                <div className="space-y-4">
                  {messages.map((message) => {
                    const isSender = message.sender_id === currentUserId;
                    return (
                      <div
                        key={message.id}
                        className={`flex ${isSender ? 'justify-end' : 'justify-start'}`}
                      >
                        <div
                          className={`max-w-[70%] rounded-2xl px-4 py-2 ${
                            isSender
                              ? 'bg-primary text-primary-foreground rounded-br-sm'
                              : 'bg-muted rounded-bl-sm'
                          }`}
                        >
                          {message.content && (
                            <p className="text-sm">{message.content}</p>
                          )}
                          <div className={`flex items-center gap-1 mt-1 ${isSender ? 'justify-end' : ''}`}>
                            <span className="text-[10px] opacity-70">
                              {format(new Date(message.created_at), 'HH:mm')}
                            </span>
                            {isSender && (
                              message.is_read
                                ? <CheckCheck className="h-3 w-3 opacity-70" />
                                : <Check className="h-3 w-3 opacity-70" />
                            )}
                          </div>
                        </div>
                      </div>
                    );
                  })}
                  <div ref={messagesEndRef} />
                </div>
              </ScrollArea>
              <div className="p-4 border-t">
                <div className="flex gap-2">
                  <Input
                    placeholder="Type a message..."
                    value={newMessage}
                    onChange={(e) => setNewMessage(e.target.value)}
                    onKeyDown={(e) => e.key === 'Enter' && !e.shiftKey && sendMessage()}
                    disabled={sending}
                  />
                  <Button onClick={sendMessage} disabled={sending || !newMessage.trim()}>
                    {sending ? (
                      <Loader2 className="h-4 w-4 animate-spin" />
                    ) : (
                      <Send className="h-4 w-4" />
                    )}
                  </Button>
                </div>
              </div>
            </CardContent>
          </>
        ) : (
          <CardContent className="flex-1 flex items-center justify-center">
            <div className="text-center text-muted-foreground">
              <MessageCircle className="h-12 w-12 mx-auto mb-3 opacity-50" />
              <p className="font-medium">Select a conversation</p>
              <p className="text-sm">Choose a contact to start messaging</p>
            </div>
          </CardContent>
        )}
      </Card>
    </div>
  );
}
