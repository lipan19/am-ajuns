import React, { useEffect, useState } from 'react';
import {
  Box,
  Typography,
  CircularProgress,
  Alert,
  Card,
  CardContent,
  CardActions,
  Button,
  Chip,
  Paper,
  Dialog,
  DialogTitle,
  DialogContent,
  DialogContentText,
  DialogActions,
} from '@mui/material';
import {
  ChildCare as ChildIcon,
  LocalActivity as ActivityIcon,
  Notifications as NotificationsIcon,
  CheckCircle as CheckCircleIcon,
} from '@mui/icons-material';
import { useTranslation } from 'react-i18next';
import { pickupService } from '../services/pickup.service';
import type { TodayActivity } from '../services/pickup.service';

const TodayActivitiesList: React.FC = () => {
  const { t } = useTranslation();

  const [activities, setActivities] = useState<TodayActivity[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [requesting, setRequesting] = useState<string | null>(null);
  const [confirmDialogOpen, setConfirmDialogOpen] = useState(false);
  const [selectedPickup, setSelectedPickup] = useState<{ childId: string; activityId: string; childName: string; activityName: string } | null>(null);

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

  const handleRequestPickupClick = (childId: string, activityId: string, childName: string, activityName: string) => {
    setSelectedPickup({ childId, activityId, childName, activityName });
    setConfirmDialogOpen(true);
  };

  const handleConfirmPickup = async () => {
    if (!selectedPickup) return;

    const key = `${selectedPickup.childId}-${selectedPickup.activityId}`;
    try {
      setRequesting(key);
      setError(null);
      setConfirmDialogOpen(false);
      await pickupService.requestPickup(selectedPickup.childId, selectedPickup.activityId);
      // Reload to update the status
      await loadActivities();
    } catch (err: unknown) {
      console.error('Failed to request pickup:', err);
      const error = err as { response?: { data?: { message?: string } } };
      setError(error.response?.data?.message || t('pickup.requestError'));
    } finally {
      setRequesting(null);
      setSelectedPickup(null);
    }
  };

  const handleCancelPickup = () => {
    setConfirmDialogOpen(false);
    setSelectedPickup(null);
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
      {error && (
        <Alert severity="error" sx={{ mb: 3 }} onClose={() => setError(null)}>
          {error}
        </Alert>
      )}

      {activities.length === 0 ? (
        <Paper sx={{ p: 4, textAlign: 'center' }}>
          <Typography variant="h2" color="text.secondary" gutterBottom>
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
                    item.pickupStatus === 'completed' ? (
                      <Chip
                        icon={<CheckCircleIcon />}
                        label={t('pickup.acknowledged')}
                        color="success"
                        sx={{ fontWeight: 500 }}
                      />
                    ) : (
                      <Chip
                        icon={<CheckCircleIcon />}
                        label={t('pickup.requested')}
                        color="warning"
                        sx={{ fontWeight: 500 }}
                      />
                    )
                  ) : !item.isAvailableNow ? (
                    <Button
                      variant="outlined"
                      color="secondary"
                      disabled
                      startIcon={<NotificationsIcon />}
                    >
                      {t('pickup.notYetAvailable')}
                    </Button>
                  ) : (
                    <Button
                      variant="contained"
                      color="secondary"
                      startIcon={isRequesting ? <CircularProgress size={20} color="inherit" /> : <NotificationsIcon />}
                      onClick={() => handleRequestPickupClick(
                        item.child.id,
                        item.activity.id,
                        `${item.child.firstName} ${item.child.lastName}`,
                        item.activity.name
                      )}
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

      {/* Confirmation Dialog */}
      <Dialog
        open={confirmDialogOpen}
        onClose={handleCancelPickup}
        aria-labelledby="confirm-pickup-dialog"
      >
        <DialogTitle id="confirm-pickup-dialog">
          {t('pickup.confirmPickupTitle')}
        </DialogTitle>
        <DialogContent>
          <DialogContentText>
            {t('pickup.confirmPickupMessage')}
          </DialogContentText>
          {selectedPickup && (
            <Box sx={{ mt: 2, p: 2, bgcolor: 'grey.100', borderRadius: 1 }}>
              <Typography variant="body2" sx={{ mb: 1 }}>
                <strong>{t('children.child')}:</strong> {selectedPickup.childName}
              </Typography>
              <Typography variant="body2">
                <strong>{t('activities.activity')}:</strong> {selectedPickup.activityName}
              </Typography>
            </Box>
          )}
        </DialogContent>
        <DialogActions>
          <Button onClick={handleCancelPickup}>
            {t('common.cancel')}
          </Button>
          <Button
            onClick={handleConfirmPickup}
            variant="contained"
            color="secondary"
            autoFocus
          >
            {t('pickup.confirmRequest')}
          </Button>
        </DialogActions>
      </Dialog>
    </Box>
  );
};

export default TodayActivitiesList;
