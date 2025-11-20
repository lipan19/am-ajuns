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
  ListItemButton,
  ListItemText,
  Divider,
} from '@mui/material';
import {
  ArrowBack as ArrowBackIcon,
  Logout as LogoutIcon,
  LocationOn as LocationIcon,
  Add as AddIcon,
  CheckCircle as CheckCircleIcon,
} from '@mui/icons-material';
import { useTranslation } from 'react-i18next';
import { useAuth } from '../contexts/AuthContext';
import LanguageSwitcher from '../components/LanguageSwitcher';
import { childService } from '../services/child.service';
import type { Child } from '../services/child.service';

interface Activity {
  id: string;
  name: string;
  description?: string;
  location?: string;
  organization: {
    id: string;
    name: string;
  };
  isActive: boolean;
}

const ActivityView: React.FC = () => {
  const { t } = useTranslation();
  const { logout } = useAuth();
  const navigate = useNavigate();
  const { id } = useParams<{ id: string }>();

  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [activity, setActivity] = useState<Activity | null>(null);
  const [children, setChildren] = useState<Child[]>([]);
  const [enrollDialogOpen, setEnrollDialogOpen] = useState(false);
  const [enrolling, setEnrolling] = useState(false);

  useEffect(() => {
    if (id) {
      loadActivity(id);
      loadChildren();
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

  const loadChildren = async () => {
    try {
      const data = await childService.getAll();
      setChildren(data);
    } catch (err: unknown) {
      console.error('Failed to load children:', err);
    }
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

  const handleEnrollChild = async (childId: string) => {
    if (!id) return;

    try {
      setEnrolling(true);
      setError(null);
      await childService.enrollChild(id, childId);
      setEnrollDialogOpen(false);
      // Reload activity and children
      await Promise.all([loadActivity(id), loadChildren()]);
    } catch (err: unknown) {
      console.error('Failed to enroll child:', err);
      const error = err as { response?: { data?: { message?: string } } };
      setError(error.response?.data?.message || t('children.enrollment.enrollError'));
    } finally {
      setEnrolling(false);
    }
  };

  const isChildEnrolled = (childId: string): boolean => {
    const child = children.find((c) => c.id === childId);
    if (!child || !activity) return false;
    return child.activities.some((a) => a.id === activity.id);
  };

  const getAvailableChildren = (): Child[] => {
    return children.filter((child) => !isChildEnrolled(child.id));
  };

  return (
    <Box sx={{ flexGrow: 1 }}>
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
            {t('activities.title')}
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

      <Container maxWidth="md" sx={{ mt: 4, mb: 4 }}>
        {error && (
          <Alert severity="error" sx={{ mb: 3 }} onClose={() => setError(null)}>
            {error}
          </Alert>
        )}

        {loading ? (
          <Box sx={{ display: 'flex', justifyContent: 'center', py: 8 }}>
            <CircularProgress />
          </Box>
        ) : activity ? (
          <Paper sx={{ p: 4 }}>
            {/* Activity Info */}
            <Box sx={{ display: 'flex', justifyContent: 'space-between', alignItems: 'start', mb: 3 }}>
              <Box>
                <Typography variant="h4" gutterBottom>
                  {activity.name}
                </Typography>
                <Chip
                  label={activity.organization.name}
                  color="primary"
                  variant="outlined"
                  sx={{ mb: 1 }}
                />
                {activity.isActive ? (
                  <Chip label={t('activities.active')} color="success" size="small" sx={{ ml: 1 }} />
                ) : (
                  <Chip label={t('activities.inactive')} color="default" size="small" sx={{ ml: 1 }} />
                )}
              </Box>
              <Button
                variant="contained"
                startIcon={<AddIcon />}
                onClick={handleEnrollClick}
                disabled={getAvailableChildren().length === 0}
              >
                {t('children.enrollment.enroll')}
              </Button>
            </Box>

            {activity.description && (
              <Box sx={{ mb: 3 }}>
                <Typography variant="h6" gutterBottom>
                  {t('activities.description')}
                </Typography>
                <Typography variant="body1" color="text.secondary">
                  {activity.description}
                </Typography>
              </Box>
            )}

            {activity.location && (
              <Box sx={{ display: 'flex', alignItems: 'center', mb: 3 }}>
                <LocationIcon sx={{ mr: 1, color: 'text.secondary' }} />
                <Typography variant="body1">
                  {activity.location}
                </Typography>
              </Box>
            )}

            <Divider sx={{ my: 3 }} />

            {/* Enrolled Children */}
            <Typography variant="h6" gutterBottom>
              {t('children.enrollment.enroll')}ed {t('children.children')}
            </Typography>
            {children.filter((child) => isChildEnrolled(child.id)).length === 0 ? (
              <Typography variant="body2" color="text.secondary" sx={{ py: 2 }}>
                {t('common.noResults')}
              </Typography>
            ) : (
              <List>
                {children
                  .filter((child) => isChildEnrolled(child.id))
                  .map((child) => (
                    <ListItem key={child.id} divider>
                      <ListItemText
                        primary={`${child.firstName} ${child.lastName}`}
                        secondary={
                          <Chip
                            icon={<CheckCircleIcon />}
                            label={t('children.enrollment.enroll')}
                            color="success"
                            size="small"
                            sx={{ mt: 0.5 }}
                          />
                        }
                      />
                    </ListItem>
                  ))}
              </List>
            )}
          </Paper>
        ) : (
          <Alert severity="error">
            {t('activities.loadError')}
          </Alert>
        )}
      </Container>

      {/* Enroll Child Dialog */}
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
                <ListItem key={child.id} disablePadding>
                  <ListItemButton
                    onClick={() => handleEnrollChild(child.id)}
                    disabled={enrolling}
                  >
                    <ListItemText
                      primary={`${child.firstName} ${child.lastName}`}
                      secondary={`${t('children.age')}: ${new Date().getFullYear() - new Date(child.dateOfBirth).getFullYear()}`}
                    />
                  </ListItemButton>
                </ListItem>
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
    </Box>
  );
};

export default ActivityView;

