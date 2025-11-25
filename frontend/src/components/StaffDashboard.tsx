import React, { useEffect, useState } from 'react';
import {
  Box,
  Typography,
  CircularProgress,
  Alert,
} from '@mui/material';
import { useTranslation } from 'react-i18next';
import { activityService } from '../services/activity.service';
import type { Activity } from '../services/activity.service';
import StaffActivePickups from './StaffActivePickups';

const StaffDashboard: React.FC = () => {
  const { t } = useTranslation();

  const [activities, setActivities] = useState<Activity[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    loadActivities();
  }, []);

  const loadActivities = async () => {
    try {
      setLoading(true);
      setError(null);
      // Get all activities (fetch all pages if needed)
      const response = await activityService.getMyActivities({ page: 1, pageSize: 100 });

      // Filter only active activities
      const activeActivities = response?.data ? response.data.filter((activity: Activity) => activity.isActive) : [];

      setActivities(activeActivities);
    } catch (err: unknown) {
      console.error('Failed to load activities:', err);
      const error = err as { response?: { data?: { message?: string } } };
      setError(error.response?.data?.message || t('activities.loadError'));
    } finally {
      setLoading(false);
    }
  };

  if (loading) {
    return (
      <Box sx={{ display: 'flex', justifyContent: 'center', py: 4 }}>
        <CircularProgress />
      </Box>
    );
  }

  return (
    <Box>
      <Typography variant="h4" gutterBottom>
        {t('staff.activePickups')}
      </Typography>
      <Typography variant="body2" color="text.secondary" gutterBottom sx={{ mb: 3 }}>
        {t('staff.activePickupsDescription')}
      </Typography>

      {error && (
        <Alert severity="error" sx={{ mb: 3 }} onClose={() => setError(null)}>
          {error}
        </Alert>
      )}

      {activities.length === 0 ? (
        <Alert severity="info">
          {t('staff.noAssignedActivities')}
        </Alert>
      ) : (
        <Box>
          {activities.map((activity) => (
            <StaffActivePickups
              key={activity.id}
              activityId={activity.id}
              activityName={activity.name}
            />
          ))}
        </Box>
      )}
    </Box>
  );
};

export default StaffDashboard;
