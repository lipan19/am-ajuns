import React, { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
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
  Card,
  CardContent,
  CardActions,
  Button,
  Chip,
} from '@mui/material';
import {
  ArrowBack as ArrowBackIcon,
  Logout as LogoutIcon,
  ChildCare as ChildIcon,
  LocalActivity as ActivityIcon,
  Notifications as NotificationsIcon,
  CheckCircle as CheckCircleIcon,
} from '@mui/icons-material';
import { useTranslation } from 'react-i18next';
import { useAuth } from '../contexts/AuthContext';
import LanguageSwitcher from '../components/LanguageSwitcher';
import { pickupService } from '../services/pickup.service';
import type { TodayActivity } from '../services/pickup.service';

const TodayActivities: React.FC = () => {
  const { t } = useTranslation();
  const { logout } = useAuth();
  const navigate = useNavigate();
  
  const [activities, setActivities] = useState<TodayActivity[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [requesting, setRequesting] = useState<string | null>(null);

  useEffect(() => {
    loadActivities();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  const loadActivities = async () => {
    try {
      setLoading(true);
      setError(null);
      const data = await pickupService.getTodayActivities();
      setActivities(data);
    } catch (err: unknown) {
      console.error('Failed to load activities:', err);
      const error = err as { response?: { data?: { message?: string } } };
      setError(error.response?.data?.message || t('pickup.loadError'));
    } finally {
      setLoading(false);
    }
  };

  const handleLogout = async () => {
    await logout();
    navigate('/login');
  };

  const handleBack = () => {
    navigate('/dashboard');
  };

  const handleRequestPickup = async (childId: string, activityId: string) => {
    const key = `${childId}-${activityId}`;
    try {
      setRequesting(key);
      setError(null);
      await pickupService.requestPickup(childId, activityId);
      // Reload to update the status
      await loadActivities();
    } catch (err: unknown) {
      console.error('Failed to request pickup:', err);
      const error = err as { response?: { data?: { message?: string } } };
      setError(error.response?.data?.message || t('pickup.requestError'));
    } finally {
      setRequesting(null);
    }
  };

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
            {t('pickup.todayActivities')}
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
        <Box sx={{ mb: 3 }}>
          <Typography variant="h4" component="h1" gutterBottom>
            {t('pickup.todayActivities')}
          </Typography>
          <Typography variant="body1" color="text.secondary">
            {t('pickup.todayActivitiesDescription')}
          </Typography>
        </Box>

        {error && (
          <Alert severity="error" sx={{ mb: 3 }} onClose={() => setError(null)}>
            {error}
          </Alert>
        )}

        {loading ? (
          <Box sx={{ display: 'flex', justifyContent: 'center', py: 8 }}>
            <CircularProgress />
          </Box>
        ) : activities.length === 0 ? (
          <Paper sx={{ p: 4, textAlign: 'center' }}>
            <ActivityIcon sx={{ fontSize: 64, color: 'text.secondary', mb: 2 }} />
            <Typography variant="h6" color="text.secondary" gutterBottom>
              {t('pickup.noActivitiesToday')}
            </Typography>
            <Typography variant="body2" color="text.secondary">
              {t('pickup.noActivitiesTodayDescription')}
            </Typography>
          </Paper>
        ) : (
          <Box sx={{ display: 'grid', gridTemplateColumns: { xs: '1fr', md: 'repeat(2, 1fr)' }, gap: 3 }}>
            {activities.map((item) => {
              const key = `${item.child.id}-${item.activity.id}`;
              const isRequesting = requesting === key;
              
              return (
                <Card key={key} elevation={2}>
                  <CardContent>
                    <Box sx={{ display: 'flex', alignItems: 'center', mb: 2 }}>
                      <ChildIcon sx={{ mr: 1, color: 'secondary.main' }} />
                      <Typography variant="h6" component="div">
                        {item.child.firstName} {item.child.lastName}
                      </Typography>
                    </Box>
                    
                    <Box sx={{ mb: 2 }}>
                      <Typography variant="subtitle1" sx={{ fontWeight: 500, display: 'flex', alignItems: 'center', gap: 1 }}>
                        <ActivityIcon sx={{ fontSize: 20 }} />
                        {item.activity.name}
                      </Typography>
                      {item.activity.location && (
                        <Typography variant="body2" color="text.secondary" sx={{ ml: 3 }}>
                          📍 {item.activity.location}
                        </Typography>
                      )}
                    </Box>

                    <Chip 
                      label={item.activity.organization.name}
                      size="small"
                      color="primary"
                      variant="outlined"
                    />
                  </CardContent>
                  
                  <CardActions sx={{ justifyContent: 'flex-end', px: 2, pb: 2 }}>
                    {item.pickupRequested ? (
                      <Chip
                        icon={<CheckCircleIcon />}
                        label={t('pickup.requested')}
                        color="success"
                        sx={{ fontWeight: 500 }}
                      />
                    ) : (
                      <Button
                        variant="contained"
                        color="secondary"
                        startIcon={isRequesting ? <CircularProgress size={20} color="inherit" /> : <NotificationsIcon />}
                        onClick={() => handleRequestPickup(item.child.id, item.activity.id)}
                        disabled={isRequesting}
                      >
                        {t('pickup.requestPickup')}
                      </Button>
                    )}
                  </CardActions>
                </Card>
              );
            })}
          </Box>
        )}
      </Container>
    </Box>
  );
};

export default TodayActivities;

