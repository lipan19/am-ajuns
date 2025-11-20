import React, { useState, useEffect } from 'react';
import { Alert, Button, Box, Collapse, IconButton } from '@mui/material';
import { Close as CloseIcon, Notifications as NotificationsIcon } from '@mui/icons-material';
import { useTranslation } from 'react-i18next';
import { oneSignalService } from '../services/onesignal.service';

const NotificationPermissionBanner: React.FC = () => {
  const { t } = useTranslation();
  const [show, setShow] = useState(false);
  const [requesting, setRequesting] = useState(false);

  useEffect(() => {
    // Check if we should show the banner
    const checkPermission = async () => {
      if (!oneSignalService.isSupported()) {
        return;
      }

      // Check if user is already subscribed
      const isSubscribed = await oneSignalService.isSubscribed();
      if (isSubscribed) {
        return;
      }

      const permission = oneSignalService.getPermissionStatus();
      // Show banner if permission is default (not asked yet)
      // And user hasn't dismissed it in this session
      const dismissed = sessionStorage.getItem('notification-banner-dismissed');
      if (permission === 'default' && !dismissed) {
        setShow(true);
      }
    };

    // Check after a short delay to ensure OneSignal is initialized
    const timeout = setTimeout(checkPermission, 2000);

    return () => clearTimeout(timeout);
  }, []);

  const handleRequestPermission = async () => {
    setRequesting(true);
    try {
      await oneSignalService.requestPermission();
      // Hide banner after requesting (regardless of outcome)
      setShow(false);
    } catch (error) {
      console.error('Failed to request notification permission:', error);
    } finally {
      setRequesting(false);
    }
  };

  const handleDismiss = () => {
    setShow(false);
    // Remember dismissal for this session
    sessionStorage.setItem('notification-banner-dismissed', 'true');
  };

  if (!show) {
    return null;
  }

  return (
    <Box sx={{ position: 'fixed', bottom: 16, left: 16, right: 16, zIndex: 1300, maxWidth: 600, margin: '0 auto' }}>
      <Collapse in={show}>
        <Alert
          severity="info"
          icon={<NotificationsIcon />}
          action={
            <Box sx={{ display: 'flex', gap: 1, alignItems: 'center' }}>
              <Button
                color="inherit"
                size="small"
                onClick={handleRequestPermission}
                disabled={requesting}
              >
                {requesting ? t('common.loading') : t('notifications.enable')}
              </Button>
              <IconButton
                size="small"
                aria-label={t('common.close')}
                color="inherit"
                onClick={handleDismiss}
              >
                <CloseIcon fontSize="small" />
              </IconButton>
            </Box>
          }
          sx={{
            '& .MuiAlert-message': {
              width: '100%',
            },
          }}
        >
          <strong>{t('notifications.enableTitle')}</strong>
          <br />
          {t('notifications.enableDescription')}
        </Alert>
      </Collapse>
    </Box>
  );
};

export default NotificationPermissionBanner;
