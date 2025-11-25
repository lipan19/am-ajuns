import React, { useEffect, useState } from 'react';
import { useParams } from 'react-router-dom';
import {
  Container,
  Box,
  Typography,
  Paper,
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
  CardActions,
  Avatar,
  ListItemButton,
  IconButton,
} from '@mui/material';
import {
  LocationOn as LocationIcon,
  Add as AddIcon,
  Person as PersonIcon,
  Phone as PhoneIcon,
  Email as EmailIcon,
  ChildCare as ChildIcon,
  School as SchoolIcon,
  Share as ShareIcon,
  NotificationsActive as NotificationsActiveIcon,
  NotificationsOff as NotificationsOffIcon,
  CheckCircle as CheckCircleIcon,
  Refresh as RefreshIcon,
} from '@mui/icons-material';
import { useTranslation } from 'react-i18next';
import { useAuth } from '../contexts/AuthContext';
import NavigationBar from '../components/NavigationBar';
import { childService } from '../services/child.service';
import { pickupService } from '../services/pickup.service';
import type { Child } from '../services/child.service';
import type { PickupRequest } from '../services/pickup.service';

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
  const { user } = useAuth();
  const { id } = useParams<{ id: string }>();

  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [activity, setActivity] = useState<Activity | null>(null);
  const [myChildren, setMyChildren] = useState<Child[]>([]);
  const [enrollDialogOpen, setEnrollDialogOpen] = useState(false);
  const [enrolling, setEnrolling] = useState(false);
  const [shareSuccess, setShareSuccess] = useState(false);
  const [pickupRequests, setPickupRequests] = useState<PickupRequest[]>([]);
  const [notificationsEnabled, setNotificationsEnabled] = useState(false);
  const [togglingNotifications, setTogglingNotifications] = useState(false);
  const [acknowledging, setAcknowledging] = useState<string | null>(null);
  const [loadingRequests, setLoadingRequests] = useState(false);

  useEffect(() => {
    if (id) {
      loadActivity(id);
      if (user?.roles?.includes('ROLE_PARENT')) {
        loadMyChildren();
      }
      if (user?.roles?.includes('ROLE_STAFF')) {
        loadPickupRequests(id);
      }
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [id]);

  // Auto-refresh pickup requests for staff
  useEffect(() => {
    if (id && user?.roles?.includes('ROLE_STAFF')) {
      const interval = setInterval(() => {
        loadPickupRequests(id);
      }, 60000); // Refresh every minute
      return () => clearInterval(interval);
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [id, user]);

  const loadActivity = async (activityId: string) => {
    try {
      setLoading(true);
      setError(null);
      const data = await childService.getActivity(activityId);
      setActivity(data);
      
      // Check if current user is staff and has notifications enabled
      if (user?.roles?.includes('ROLE_STAFF') && data.staffAssignments) {
        console.log('data.staffAssignments', data.staffAssignments);
        console.log('user.id', user.id);
        const myAssignment = data.staffAssignments.find(
          (assignment: StaffMember) => assignment.staff.id === user.id
        );
        console.log('myAssignment', myAssignment);
        if (myAssignment && 'notificationsEnabled' in myAssignment) {
          setNotificationsEnabled((myAssignment as { notificationsEnabled?: boolean }).notificationsEnabled || false);
        }
      }
    } catch (err: unknown) {
      console.error('Failed to load activity:', err);
      const error = err as { response?: { data?: { message?: string } } };
      setError(error.response?.data?.message || t('activities.loadError'));
    } finally {
      setLoading(false);
    }
  };

  const loadPickupRequests = async (activityId: string) => {
    try {
      setLoadingRequests(true);
      const requests = await pickupService.getActivityRequests(activityId);
      setPickupRequests(requests);
    } catch (err: unknown) {
      console.error('Failed to load pickup requests:', err);
    } finally {
      setLoadingRequests(false);
    }
  };

  const handleAcknowledge = async (requestId: string) => {
    if (!id) return;

    try {
      setAcknowledging(requestId);
      setError(null);
      await pickupService.acknowledgeRequest(id, requestId);
      await loadPickupRequests(id);
    } catch (err: unknown) {
      console.error('Failed to acknowledge request:', err);
      const error = err as { response?: { data?: { message?: string } } };
      setError(error.response?.data?.message || t('pickup.acknowledgeError'));
    } finally {
      setAcknowledging(null);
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

  const handleEnrollClick = () => {
    setEnrollDialogOpen(true);
  };

  const handleToggleNotifications = async () => {
    if (!id) return;
    
    try {
      setTogglingNotifications(true);
      setError(null);
      
      if (notificationsEnabled) {
        await pickupService.unsubscribe(id);
        setNotificationsEnabled(false);
      } else {
        await pickupService.subscribe(id);
        setNotificationsEnabled(true);
      }
    } catch (err: unknown) {
      console.error('Failed to toggle notifications:', err);
      const error = err as { response?: { data?: { message?: string } } };
      setError(error.response?.data?.message || t('pickup.notificationToggleError'));
    } finally {
      setTogglingNotifications(false);
    }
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
      <NavigationBar title={t('activities.viewActivity')} />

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

                {/* Action Buttons */}
                <Box sx={{ display: 'flex', gap: 2, mb: 3, justifyContent: 'flex-start' }}>
                  {user?.roles?.includes('ROLE_STAFF') && (
                    <Button
                      variant={notificationsEnabled ? 'contained' : 'outlined'}
                      startIcon={togglingNotifications ? <CircularProgress size={20} /> : (notificationsEnabled ? <NotificationsActiveIcon /> : <NotificationsOffIcon />)}
                      onClick={handleToggleNotifications}
                      size="large"
                      color={notificationsEnabled ? 'success' : 'inherit'}
                      disabled={togglingNotifications}
                    >
                      {notificationsEnabled ? t('pickup.notificationsOn') : t('pickup.notificationsOff')}
                    </Button>
                  )}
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
            </Paper>

            

            {/* Pickup Requests Section - Staff Only */}
            {user?.roles?.includes('ROLE_STAFF') && (
              <>
                {/* Active Pickup Requests */}
                <Paper sx={{ p: 3, mb: 3 }}>
                  <Box sx={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', mb: 2 }}>
                    <Typography variant="h5" sx={{ fontWeight: 600 }}>
                      {t('staff.activePickups')}
                    </Typography>
                    <IconButton
                      size="small"
                      onClick={() => id && loadPickupRequests(id)}
                      disabled={loadingRequests}
                      title={t('common.refresh')}
                    >
                      <RefreshIcon />
                    </IconButton>
                  </Box>

                  {pickupRequests.filter(r => r.status === 'pending').length === 0 ? (
                    <Paper sx={{ p: 3, textAlign: 'center', bgcolor: 'action.hover' }}>
                      <CheckCircleIcon sx={{ fontSize: 48, color: 'success.main', mb: 1 }} />
                      <Typography variant="body2" color="text.secondary">
                        {t('staff.noActivePickups')}
                      </Typography>
                    </Paper>
                  ) : (
                    <Box sx={{ display: 'flex', flexDirection: 'column', gap: 2 }}>
                      {pickupRequests
                        .filter(r => r.status === 'pending')
                        .map((request) => (
                          <Card key={request.id} elevation={3} sx={{ bgcolor: 'warning.light' }}>
                            <CardContent>
                              <Box sx={{ display: 'flex', alignItems: 'center', mb: 1 }}>
                                <ChildIcon sx={{ mr: 1, color: 'warning.dark' }} />
                                <Typography variant="h6" component="div">
                                  {request.child.firstName} {request.child.lastName}
                                </Typography>
                              </Box>

                              <Typography variant="body2" color="text.secondary" sx={{ mb: 1 }}>
                                <strong>{t('pickup.requestedBy')}:</strong> {request.requestedBy.firstName} {request.requestedBy.lastName}
                              </Typography>

                              <Typography variant="body2" color="text.secondary">
                                <strong>{t('pickup.requestedAt')}:</strong>{' '}
                                {new Date(request.requestedAt).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}
                              </Typography>

                              <Chip
                                label={t('pickup.pending')}
                                size="small"
                                color="warning"
                                sx={{ mt: 1 }}
                              />
                            </CardContent>

                            <CardActions sx={{ justifyContent: 'flex-end', px: 2, pb: 2 }}>
                              <Button
                                variant="contained"
                                color="success"
                                size="small"
                                startIcon={acknowledging === request.id ? <CircularProgress size={16} color="inherit" /> : <CheckCircleIcon />}
                                onClick={() => handleAcknowledge(request.id)}
                                disabled={acknowledging === request.id}
                              >
                                {t('staff.acknowledge')}
                              </Button>
                            </CardActions>
                          </Card>
                        ))}
                    </Box>
                  )}
                </Paper>

                {/* Acknowledged Pickups */}
                {pickupRequests.filter(r => r.status === 'completed').length > 0 && (
                  <Paper sx={{ p: 3, mb: 3 }}>
                    <Typography variant="h5" sx={{ fontWeight: 600, mb: 2 }}>
                      {t('pickup.acknowledgedPickups')}
                    </Typography>

                    <Box sx={{ display: 'flex', flexDirection: 'column', gap: 2 }}>
                      {pickupRequests
                        .filter(r => r.status === 'completed')
                        .map((request) => (
                          <Card key={request.id} elevation={1} sx={{ bgcolor: 'success.50' }}>
                            <CardContent>
                              <Box sx={{ display: 'flex', alignItems: 'center', mb: 1 }}>
                                <CheckCircleIcon sx={{ mr: 1, color: 'success.main' }} />
                                <Typography variant="h6" component="div">
                                  {request.child.firstName} {request.child.lastName}
                                </Typography>
                              </Box>

                              <Typography variant="body2" color="text.secondary" sx={{ mb: 1 }}>
                                <strong>{t('pickup.requestedBy')}:</strong> {request.requestedBy.firstName} {request.requestedBy.lastName}
                              </Typography>

                              <Typography variant="body2" color="text.secondary">
                                <strong>{t('pickup.requestedAt')}:</strong>{' '}
                                {new Date(request.requestedAt).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}
                              </Typography>

                              <Chip
                                label={t('pickup.completed')}
                                size="small"
                                color="success"
                                sx={{ mt: 1 }}
                              />
                            </CardContent>
                          </Card>
                        ))}
                    </Box>
                  </Paper>
                )}
              </>
            )}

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
