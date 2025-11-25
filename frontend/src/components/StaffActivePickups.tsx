import React, { useEffect, useState, useRef } from 'react';
import { useNavigate } from 'react-router-dom';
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
  IconButton,
} from '@mui/material';
import {
  ChildCare as ChildIcon,
  CheckCircle as CheckCircleIcon,
  Refresh as RefreshIcon,
  VolumeUp as VolumeUpIcon,
  VolumeOff as VolumeOffIcon,
  Visibility as VisibilityIcon,
} from '@mui/icons-material';
import { useTranslation } from 'react-i18next';
import { pickupService } from '../services/pickup.service';
import type { PickupRequest } from '../services/pickup.service';
import { generateDingDongAudio } from '../utils/audioUtils';

interface StaffActivePickupsProps {
  activityId: string;
  activityName: string;
}

const StaffActivePickups: React.FC<StaffActivePickupsProps> = ({ activityId, activityName }) => {
  const { t } = useTranslation();
  const navigate = useNavigate();

  const [requests, setRequests] = useState<PickupRequest[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [acknowledging, setAcknowledging] = useState<string | null>(null);
  const [soundEnabled, setSoundEnabled] = useState(true);

  const audioRef = useRef<HTMLAudioElement | null>(null);

  useEffect(() => {
    // Generate doorbell sound
    const audioData = generateDingDongAudio();
    audioRef.current = new Audio(audioData);
  }, []);

  useEffect(() => {
    loadRequests();
    const interval = setInterval(loadRequests, 60000); // Refresh every minute
    return () => clearInterval(interval);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [activityId]);

  const loadRequests = async () => {
    try {
      setLoading(true);
      setError(null);
      const data = await pickupService.getActivityRequests(activityId);

      // Filter only pending requests
      const pendingRequests = data.filter(r => r.status === 'pending');

      // Play sound if there are new requests
      if (soundEnabled && pendingRequests.length) {
        playNotificationSound();
      }

      setRequests(pendingRequests);
    } catch (err: unknown) {
      console.error('Failed to load pickup requests:', err);
      const error = err as { response?: { data?: { message?: string } } };
      setError(error.response?.data?.message || t('pickup.loadError'));
    } finally {
      setLoading(false);
    }
  };

  const playNotificationSound = () => {
    if (audioRef.current) {
      audioRef.current.currentTime = 0; // Reset to start
      audioRef.current.play().catch((e: unknown) => console.error('Error playing sound:', e));
    }
  };

  const handleAcknowledge = async (requestId: string) => {
    try {
      setAcknowledging(requestId);
      setError(null);
      await pickupService.acknowledgeRequest(activityId, requestId);
      await loadRequests();
    } catch (err: unknown) {
      console.error('Failed to acknowledge request:', err);
      const error = err as { response?: { data?: { message?: string } } };
      setError(error.response?.data?.message || t('pickup.acknowledgeError'));
    } finally {
      setAcknowledging(null);
    }
  };

  const toggleSound = () => {
    setSoundEnabled(!soundEnabled);
  };

  const handleViewActivity = () => {
    navigate(`/activities/${activityId}/view`);
  };

  if (loading && requests.length === 0) {
    return (
      <Box sx={{ display: 'flex', justifyContent: 'center', py: 2 }}>
        <CircularProgress size={24} />
      </Box>
    );
  }

  return (
    <Paper elevation={2} sx={{ p: 3, mt: 3 }}>
      <Box sx={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', mb: 2 }}>
        <Typography variant="h6">
          {activityName}
        </Typography>
        <Box sx={{ display: 'flex', gap: 1 }}>
          <Button
            size="small"
            variant="outlined"
            startIcon={<VisibilityIcon />}
            onClick={handleViewActivity}
          >
            {t('common.view')}
          </Button>
          <IconButton size="small" onClick={toggleSound} title={soundEnabled ? t('staff.soundOn') : t('staff.soundOff')}>
            {!soundEnabled ? <VolumeUpIcon /> : <VolumeOffIcon />}
          </IconButton>
          <IconButton size="small" onClick={loadRequests} disabled={loading} title={t('common.refresh')}>
            <RefreshIcon />
          </IconButton>
        </Box>
      </Box>

      {error && (
        <Alert severity="error" sx={{ mb: 2 }} onClose={() => setError(null)}>
          {error}
        </Alert>
      )}

      {requests.length === 0 ? (
        <Paper sx={{ p: 3, textAlign: 'center', bgcolor: 'action.hover' }}>
          <CheckCircleIcon sx={{ fontSize: 48, color: 'success.main', mb: 1 }} />
          <Typography variant="body2" color="text.secondary">
            {t('staff.noActivePickups')}
          </Typography>
        </Paper>
      ) : (
        <Box sx={{ display: 'flex', flexDirection: 'column', gap: 2 }}>
          {requests.map((request) => (
            <Card key={request.id} elevation={3}>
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
  );
};

export default StaffActivePickups;
