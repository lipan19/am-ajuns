import React, { useEffect, useState } from 'react';
import { useNavigate, useParams } from 'react-router-dom';
import {
  Container,
  Box,
  Typography,
  Paper,
  AppBar,
  Toolbar,
  IconButton,
  CircularProgress,
  Alert,
  Button,
  Chip,
  Dialog,
  DialogTitle,
  DialogContent,
  DialogActions,
  List,
  ListItem,
  ListItemText,
  Divider,
  Card,
  CardContent,
  Avatar,
  ListItemButton,
} from '@mui/material';
import {
  ArrowBack as ArrowBackIcon,
  Logout as LogoutIcon,
  LocationOn as LocationIcon,
  Add as AddIcon,
  Person as PersonIcon,
  Phone as PhoneIcon,
  Email as EmailIcon,
  ChildCare as ChildIcon,
  School as SchoolIcon,
  Share as ShareIcon,
} from '@mui/icons-material';
import { useTranslation } from 'react-i18next';
import { useAuth } from '../contexts/AuthContext';
import LanguageSwitcher from '../components/LanguageSwitcher';
import { childService } from '../services/child.service';
import type { Child } from '../services/child.service';

interface StaffMember {
  id: string;
  staff: {
    id: string;
    email: string;
    firstName: string;
    lastName: string;
    phone?: string;
  };
}

interface ChildData {
  id: string;
  firstName: string;
  lastName: string;
  dateOfBirth: string;
  photoUrl?: string;
  familyMembers?: Array<{
    id: string;
    familyMember: {
      firstName: string;
      lastName: string;
      email: string;
      phone?: string;
    };
    relationship: string;
    canPickup: boolean;
    isPrimary: boolean;
  }>;
}

interface Activity {
  id: string;
  name: string;
  description?: string;
  location?: string;
  organization: {
    id: string;
    name: string;
  };
  staffAssignments: StaffMember[];
  children: ChildData[];
  isActive: boolean;
  userRole: 'admin_or_staff' | 'parent';
}

const ActivityView: React.FC = () => {
  const { t } = useTranslation();
  const { user, logout } = useAuth();
  const navigate = useNavigate();
  const { id } = useParams<{ id: string }>();

  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [activity, setActivity] = useState<Activity | null>(null);
  const [myChildren, setMyChildren] = useState<Child[]>([]);
  const [enrollDialogOpen, setEnrollDialogOpen] = useState(false);
  const [enrolling, setEnrolling] = useState(false);
  const [shareSuccess, setShareSuccess] = useState(false);

  useEffect(() => {
    if (id) {
      loadActivity(id);
      if (user?.roles?.includes('ROLE_PARENT')) {
        loadMyChildren();
      }
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [id]);

  const loadActivity = async (activityId: string) => {
    try {
      setLoading(true);
      setError(null);
      const data = await childService.getActivity(activityId);
      setActivity(data);
    } catch (err: unknown) {
      console.error('Failed to load activity:', err);
      const error = err as { response?: { data?: { message?: string } } };
      setError(error.response?.data?.message || t('activities.loadError'));
    } finally {
      setLoading(false);
    }
  };

  const loadMyChildren = async () => {
    try {
      const data = await childService.getAll();
      setMyChildren(data);
    } catch (err: unknown) {
      console.error('Failed to load children:', err);
    }
  };

  const calculateAge = (dateOfBirth: string): number => {
    const today = new Date();
    const birthDate = new Date(dateOfBirth);
    let age = today.getFullYear() - birthDate.getFullYear();
    const monthDiff = today.getMonth() - birthDate.getMonth();
    if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
      age--;
    }
    return age;
  };

  const handleLogout = async () => {
    await logout();
    navigate('/login');
  };

  const handleBack = () => {
    navigate(-1);
  };

  const handleEnrollClick = () => {
    setEnrollDialogOpen(true);
  };

  const handleShare = async () => {
    const shareUrl = `${window.location.origin}/activities/${id}/view`;
    
    try {
      // Try modern clipboard API first
      if (navigator.clipboard && window.isSecureContext) {
        await navigator.clipboard.writeText(shareUrl);
        setShareSuccess(true);
        setTimeout(() => setShareSuccess(false), 3000);
        return;
      }
      
      // Fallback to older method
      const textArea = document.createElement('textarea');
      textArea.value = shareUrl;
      textArea.style.position = 'fixed';
      textArea.style.left = '-999999px';
      textArea.style.top = '-999999px';
      document.body.appendChild(textArea);
      textArea.focus();
      textArea.select();
      
      const successful = document.execCommand('copy');
      document.body.removeChild(textArea);
      
      if (successful) {
        setShareSuccess(true);
        setTimeout(() => setShareSuccess(false), 3000);
      } else {
        throw new Error('Copy command failed');
      }
    } catch (err) {
      console.error('Failed to copy link:', err);
      // Show the link in a prompt as last resort
      window.prompt(t('activities.copyLinkManually'), shareUrl);
    }
  };

  const handleEnrollChild = async (childId: string) => {
    if (!id) return;

    try {
      setEnrolling(true);
      setError(null);
      await childService.enrollChild(id, childId);
      setEnrollDialogOpen(false);
      // Reload activity and children
      await Promise.all([loadActivity(id), loadMyChildren()]);
    } catch (err: unknown) {
      console.error('Failed to enroll child:', err);
      const error = err as { response?: { data?: { message?: string } } };
      setError(error.response?.data?.message || t('children.enrollment.enrollError'));
    } finally {
      setEnrolling(false);
    }
  };

  const isChildEnrolled = (childId: string): boolean => {
    if (!activity) return false;
    return activity.children.some((c) => c.id === childId);
  };

  const getAvailableChildren = (): Child[] => {
    return myChildren.filter((child) => !isChildEnrolled(child.id));
  };

  const isParent = user?.roles?.includes('ROLE_PARENT');
  const isAdminOrStaff = activity?.userRole === 'admin_or_staff';

  return (
    <Box sx={{ flexGrow: 1, bgcolor: 'grey.50', minHeight: '100vh' }}>
      <AppBar position="static">
        <Toolbar>
          <IconButton
            edge="start"
            color="inherit"
            onClick={handleBack}
            sx={{ mr: 2 }}
          >
            <ArrowBackIcon />
          </IconButton>
          <Typography variant="h6" component="div" sx={{ flexGrow: 1 }}>
            {t('activities.viewActivity')}
          </Typography>
          <LanguageSwitcher />
          <IconButton
            color="inherit"
            onClick={handleLogout}
            aria-label="logout"
          >
            <LogoutIcon />
          </IconButton>
        </Toolbar>
      </AppBar>

      <Container maxWidth="lg" sx={{ mt: 4, mb: 4 }}>
        {error && (
          <Alert severity="error" sx={{ mb: 3 }} onClose={() => setError(null)}>
            {error}
          </Alert>
        )}

        {shareSuccess && (
          <Alert severity="success" sx={{ mb: 3 }} onClose={() => setShareSuccess(false)}>
            {t('activities.shareLinkSuccess')}
          </Alert>
        )}

        {loading ? (
          <Box sx={{ display: 'flex', justifyContent: 'center', py: 8 }}>
            <CircularProgress />
          </Box>
        ) : activity ? (
          <>
            {/* Activity Header */}
            <Paper sx={{ p: 4, mb: 3 }}>
              <Box sx={{ display: 'flex', justifyContent: 'space-between', alignItems: 'start', mb: 2 }}>
                <Box sx={{ flex: 1 }}>
                  <Typography variant="h3" gutterBottom sx={{ fontWeight: 600 }}>
                    {activity.name}
                  </Typography>
                  <Box sx={{ display: 'flex', gap: 1, mb: 2 }}>
                    <Chip
                      label={activity.organization.name}
                      color="primary"
                      icon={<SchoolIcon />}
                    />
                    {activity.isActive ? (
                      <Chip label={t('activities.active')} color="success" />
                    ) : (
                      <Chip label={t('activities.inactive')} color="default" />
                    )}
                  </Box>
                </Box>
                <Box sx={{ display: 'flex', gap: 2 }}>
                  {isAdminOrStaff && (
                    <Button
                      variant="outlined"
                      startIcon={<ShareIcon />}
                      onClick={handleShare}
                      size="large"
                      color="secondary"
                    >
                      {t('activities.shareLink')}
                    </Button>
                  )}
                  {isParent && (
                    <Button
                      variant="contained"
                      startIcon={<AddIcon />}
                      onClick={handleEnrollClick}
                      disabled={getAvailableChildren().length === 0}
                      size="large"
                    >
                      {t('children.enrollment.enroll')}
                    </Button>
                  )}
                </Box>
              </Box>

              {activity.description && (
                <Box sx={{ mb: 2 }}>
                  <Typography variant="h6" gutterBottom sx={{ fontWeight: 500 }}>
                    {t('activities.description')}
                  </Typography>
                  <Typography variant="body1" color="text.secondary">
                    {activity.description}
                  </Typography>
                </Box>
              )}

              {activity.location && (
                <Box sx={{ display: 'flex', alignItems: 'center', mt: 2 }}>
                  <LocationIcon sx={{ mr: 1, color: 'primary.main' }} />
                  <Typography variant="body1">
                    {activity.location}
                  </Typography>
                </Box>
              )}
            </Paper>

            <Box sx={{ display: 'grid', gridTemplateColumns: { xs: '1fr', md: '1fr 1fr' }, gap: 3 }}>
              {/* Staff Section */}
              <Box>
                <Card>
                  <CardContent>
                    <Box sx={{ display: 'flex', alignItems: 'center', mb: 3 }}>
                      <PersonIcon sx={{ mr: 1, color: 'primary.main' }} />
                      <Typography variant="h5" sx={{ fontWeight: 600 }}>
                        {t('activities.staff')}
                      </Typography>
                      <Chip 
                        label={activity.staffAssignments.length} 
                        size="small" 
                        sx={{ ml: 1 }}
                      />
                    </Box>
                    {activity.staffAssignments.length === 0 ? (
                      <Typography variant="body2" color="text.secondary" align="center" sx={{ py: 4 }}>
                        {t('activities.noStaff')}
                      </Typography>
                    ) : (
                      <List>
                        {activity.staffAssignments.map((assignment, index) => (
                          <React.Fragment key={assignment.id}>
                            {index > 0 && <Divider />}
                            <ListItem sx={{ px: 0, py: 2 }}>
                              <Avatar sx={{ mr: 2, bgcolor: 'primary.main' }}>
                                {assignment.staff.firstName[0]}{assignment.staff.lastName[0]}
                              </Avatar>
                              <ListItemText
                                primary={
                                  <Typography variant="subtitle1" sx={{ fontWeight: 500 }}>
                                    {assignment.staff.firstName} {assignment.staff.lastName}
                                  </Typography>
                                }
                                secondary={
                                  <Box component="span" sx={{ mt: 0.5, display: 'block' }}>
                                    <Box component="span" sx={{ display: 'flex', alignItems: 'center', mb: 0.5 }}>
                                      <EmailIcon sx={{ fontSize: 16, mr: 0.5, color: 'text.secondary' }} />
                                      <Typography component="span" variant="body2" color="text.secondary">
                                        {assignment.staff.email}
                                      </Typography>
                                    </Box>
                                    {assignment.staff.phone && (
                                      <Box component="span" sx={{ display: 'flex', alignItems: 'center' }}>
                                        <PhoneIcon sx={{ fontSize: 16, mr: 0.5, color: 'text.secondary' }} />
                                        <Typography component="span" variant="body2" color="text.secondary">
                                          {assignment.staff.phone}
                                        </Typography>
                                      </Box>
                                    )}
                                  </Box>
                                }
                              />
                            </ListItem>
                          </React.Fragment>
                        ))}
                      </List>
                    )}
                  </CardContent>
                </Card>
              </Box>

              {/* Children Section */}
              <Box>
                <Card>
                  <CardContent>
                    <Box sx={{ display: 'flex', alignItems: 'center', mb: 3 }}>
                      <ChildIcon sx={{ mr: 1, color: 'secondary.main' }} />
                      <Typography variant="h5" sx={{ fontWeight: 600 }}>
                        {isAdminOrStaff ? t('activities.allChildren') : t('activities.myChildren')}
                      </Typography>
                      <Chip 
                        label={activity.children.length} 
                        size="small" 
                        color="secondary"
                        sx={{ ml: 1 }}
                      />
                    </Box>
                    {activity.children.length === 0 ? (
                      <Typography variant="body2" color="text.secondary" align="center" sx={{ py: 4 }}>
                        {isParent ? t('activities.noEnrolledChildren') : t('activities.noChildrenYet')}
                      </Typography>
                    ) : (
                      <List>
                        {activity.children.map((child, index) => (
                          <React.Fragment key={child.id}>
                            {index > 0 && <Divider />}
                            <ListItem sx={{ px: 0, py: 2 }}>
                              <Avatar sx={{ mr: 2, bgcolor: 'secondary.main' }}>
                                {child.firstName[0]}{child.lastName[0]}
                              </Avatar>
                              <ListItemText
                                primary={
                                  <Typography variant="subtitle1" sx={{ fontWeight: 500 }}>
                                    {child.firstName} {child.lastName}
                                  </Typography>
                                }
                              />
                            </ListItem>
                          </React.Fragment>
                        ))}
                      </List>
                    )}
                  </CardContent>
                </Card>
              </Box>
            </Box>
          </>
        ) : (
          <Alert severity="error">
            {t('activities.loadError')}
          </Alert>
        )}
      </Container>

      {/* Enroll Child Dialog - Parents Only */}
      {isParent && (
        <Dialog
          open={enrollDialogOpen}
          onClose={() => !enrolling && setEnrollDialogOpen(false)}
          maxWidth="sm"
          fullWidth
        >
          <DialogTitle>{t('children.enrollment.selectChild')}</DialogTitle>
          <DialogContent>
            {getAvailableChildren().length === 0 ? (
              <Typography variant="body2" color="text.secondary" sx={{ py: 2, textAlign: 'center' }}>
                {t('children.enrollment.noChildrenToEnroll')}
              </Typography>
            ) : (
              <List>
                {getAvailableChildren().map((child) => (
                  <ListItemButton
                    key={child.id}
                    onClick={() => handleEnrollChild(child.id)}
                    disabled={enrolling}
                    sx={{
                      borderRadius: 1,
                      mb: 1,
                    }}
                  >
                    <Avatar sx={{ mr: 2, bgcolor: 'secondary.main' }}>
                      {child.firstName[0]}{child.lastName[0]}
                    </Avatar>
                    <ListItemText
                      primary={`${child.firstName} ${child.lastName}`}
                      secondary={`${t('children.age')}: ${calculateAge(child.dateOfBirth)} ${t('common.years')}`}
                    />
                  </ListItemButton>
                ))}
              </List>
            )}
          </DialogContent>
          <DialogActions>
            <Button onClick={() => setEnrollDialogOpen(false)} disabled={enrolling}>
              {t('common.cancel')}
            </Button>
          </DialogActions>
        </Dialog>
      )}
    </Box>
  );
};

export default ActivityView;
