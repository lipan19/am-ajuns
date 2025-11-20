import React from 'react';
import { useNavigate } from 'react-router-dom';
import {
  Container,
  Box,
  Typography,
  Paper,
  AppBar,
  Toolbar,
  IconButton,
  Button,
} from '@mui/material';
import LogoutIcon from '@mui/icons-material/Logout';
import { useTranslation } from 'react-i18next';
import { useAuth } from '../contexts/AuthContext';
import LanguageSwitcher from '../components/LanguageSwitcher';

const Dashboard: React.FC = () => {
  const { t } = useTranslation();
  const { user, logout } = useAuth();
  const navigate = useNavigate();

  const handleLogout = async () => {
    await logout();
    navigate('/login');
  };

  return (
    <Box sx={{ flexGrow: 1 }}>
      <AppBar position="static">
        <Toolbar>
          <Typography variant="h6" component="div" sx={{ flexGrow: 1 }}>
            {t('app.name')}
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
            <Typography variant="body1" paragraph>
              <strong>Role:</strong> {user?.roles?.filter(r => r !== 'ROLE_USER').join(', ')}
            </Typography>
            <Typography variant="body1" paragraph>
              <strong>Locale:</strong> {user?.locale}
            </Typography>
          </Box>

          <Box sx={{ mt: 4 }}>
            <Typography variant="body1" color="text.secondary" gutterBottom>
              🚧 Dashboard content is under development. More features coming soon!
            </Typography>
          </Box>

          {/* Admin Actions - Show for ROLE_ADMIN or ROLE_ORGANIZATION_ADMIN */}
          {(user?.roles?.includes('ROLE_ADMIN') || user?.roles?.includes('ROLE_ORGANIZATION_ADMIN')) && (
            <Box sx={{ mt: 4 }}>
              <Typography variant="h6" gutterBottom>
                {user?.roles?.includes('ROLE_ADMIN') 
                  ? `${t('nav.admin')} - ${t('common.generalAdmin')}`
                  : `${t('nav.admin')} - ${t('common.organizationAdmin')}`
                }
              </Typography>
              <Typography variant="body2" color="text.secondary" gutterBottom>
                {user?.roles?.includes('ROLE_ADMIN')
                  ? 'You have full access to all organizations'
                  : 'You can manage your own organizations'
                }
              </Typography>
              <Box sx={{ display: 'flex', gap: 2, flexWrap: 'wrap', mt: 2 }}>
                <Button
                  variant="contained"
                  color="primary"
                  size="large"
                  onClick={() => navigate('/admin/organizations')}
                >
                  {t('organizations.viewOrganizations')}
                </Button>
              </Box>
            </Box>
          )}

          {/* Staff Actions - Show for ROLE_STAFF */}
          {user?.roles?.includes('ROLE_STAFF') && (
            <Box sx={{ mt: 4 }}>
              <Typography variant="h6" gutterBottom>
                {t('nav.staff')} {t('common.actions')}
              </Typography>
              <Typography variant="body2" color="text.secondary" gutterBottom>
                {t('activities.viewYourActivities')}
              </Typography>
              <Box sx={{ display: 'flex', gap: 2, flexWrap: 'wrap', mt: 2 }}>
                <Button
                  variant="contained"
                  color="info"
                  size="large"
                  onClick={() => navigate('/staff/activities')}
                >
                  {t('activities.myActivities')}
                </Button>
              </Box>
            </Box>
          )}

          {/* Parent Actions - Show for ROLE_PARENT */}
          {user?.roles?.includes('ROLE_PARENT') && (
            <Box sx={{ mt: 4 }}>
              <Typography variant="h6" gutterBottom>
                {t('nav.parent')} {t('common.actions')}
              </Typography>
              <Typography variant="body2" color="text.secondary" gutterBottom>
                {t('children.manageYourChildren')}
              </Typography>
              <Box sx={{ display: 'flex', gap: 2, flexWrap: 'wrap', mt: 2 }}>
                <Button
                  variant="contained"
                  color="warning"
                  size="large"
                  onClick={() => navigate('/parent/today-activities')}
                >
                  {t('pickup.todayActivities')}
                </Button>
                <Button
                  variant="contained"
                  color="secondary"
                  size="large"
                  onClick={() => navigate('/parent/children')}
                >
                  {t('children.title')}
                </Button>
              </Box>
            </Box>
          )}
        </Paper>
      </Container>
    </Box>
  );
};

export default Dashboard;

