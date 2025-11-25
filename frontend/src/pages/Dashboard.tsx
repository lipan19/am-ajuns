import React from 'react';
import {
  Container,
  Box,
  Typography,
  Paper,
} from '@mui/material';
import { useTranslation } from 'react-i18next';
import { useAuth } from '../contexts/AuthContext';
import NavigationBar from '../components/NavigationBar';
import TodayActivitiesList from '../components/TodayActivitiesList';
import StaffDashboard from '../components/StaffDashboard';

const Dashboard: React.FC = () => {
  const { t } = useTranslation();
  const { user } = useAuth();

  return (
    <Box sx={{ flexGrow: 1 }}>
      <NavigationBar title={t('nav.dashboard')} />

      <Container maxWidth="lg" sx={{ mt: 4 }}>
        <Paper elevation={2} sx={{ p: 4 }}>
          <Typography variant="h4" gutterBottom>
            {t('nav.dashboard')}
          </Typography>
          <Typography variant="h6" color="text.secondary" gutterBottom>
            Welcome, {user?.fullName || user?.firstName}!
          </Typography>
          
          <Box sx={{ mt: 3 }}>
            <Typography variant="body1" paragraph>
              <strong>Email:</strong> {user?.email}
            </Typography>
          </Box>
        </Paper>

        {/* Parent - Today's Activities */}
        {user?.roles?.includes('ROLE_PARENT') && (
          <Paper elevation={2} sx={{ p: 4, mt: 3 }}>
            <Box>
              <Typography variant="h4" gutterBottom>
                {t('pickup.todayActivities')}
              </Typography>
              <Typography variant="body2" color="text.secondary" gutterBottom sx={{ mb: 3 }}>
                {t('pickup.todayActivitiesDescription')}
              </Typography>
              <TodayActivitiesList />
            </Box>
          </Paper>
        )}

        {/* Staff - Active Pickups */}
        {user?.roles?.includes('ROLE_STAFF') && (
          <Paper elevation={2} sx={{ p: 4, mt: 3 }}>
            <StaffDashboard />
          </Paper>
        )}
      </Container>
    </Box>
  );
};

export default Dashboard;

