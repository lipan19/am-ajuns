import React, { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import {
  AppBar,
  Toolbar,
  IconButton,
  Typography,
  Drawer,
  List,
  ListItem,
  ListItemButton,
  ListItemIcon,
  ListItemText,
  Divider,
  Box,
} from '@mui/material';
import {
  Menu as MenuIcon,
  Logout as LogoutIcon,
  Dashboard as DashboardIcon,
  Business as BusinessIcon,
  LocalActivity as ActivityIcon,
  ChildCare as ChildIcon,
  Today as TodayIcon,
  AccountCircle as AccountIcon,
} from '@mui/icons-material';
import { useTranslation } from 'react-i18next';
import { useAuth } from '../contexts/AuthContext';
import LanguageSwitcher from './LanguageSwitcher';

interface NavigationBarProps {
  title?: string;
}

const NavigationBar: React.FC<NavigationBarProps> = ({
  title
}) => {
  const { t } = useTranslation();
  const { user, logout } = useAuth();
  const navigate = useNavigate();
  const [drawerOpen, setDrawerOpen] = useState(false);

  const handleLogout = async () => {
    await logout();
    navigate('/login');
  };

  const handleDrawerToggle = () => {
    setDrawerOpen(!drawerOpen);
  };

  const handleNavigate = (path: string) => {
    navigate(path);
    setDrawerOpen(false);
  };

  const isAdmin = user?.roles?.includes('ROLE_ADMIN') || user?.roles?.includes('ROLE_ORGANIZATION_ADMIN');
  const isStaff = user?.roles?.includes('ROLE_STAFF');
  const isParent = user?.roles?.includes('ROLE_PARENT');

  const drawerContent = (
    <Box sx={{ width: 280 }} role="presentation">
      <Box sx={{ p: 2, bgcolor: 'primary.main', color: 'white' }}>
        <Typography variant="h6" noWrap>
          {t('app.name')}
        </Typography>
        <Typography variant="body2" sx={{ opacity: 0.9 }}>
          {user?.fullName || user?.firstName}
        </Typography>
        <Typography variant="caption" sx={{ opacity: 0.7 }}>
          {user?.email}
        </Typography>
      </Box>
      <Divider />
      <List>
        <ListItem disablePadding>
          <ListItemButton onClick={() => handleNavigate('/dashboard')}>
            <ListItemIcon>
              <DashboardIcon />
            </ListItemIcon>
            <ListItemText primary={t('nav.dashboard')} />
          </ListItemButton>
        </ListItem>

        {isAdmin && (
          <>
            <Divider sx={{ my: 1 }} />
            <ListItem disablePadding>
              <ListItemButton onClick={() => handleNavigate('/admin/organizations')}>
                <ListItemIcon>
                  <BusinessIcon />
                </ListItemIcon>
                <ListItemText
                  primary={t('organizations.title')}
                  secondary={t('nav.admin')}
                />
              </ListItemButton>
            </ListItem>
          </>
        )}

        {isStaff && (
          <>
            <Divider sx={{ my: 1 }} />
            <ListItem disablePadding>
              <ListItemButton onClick={() => handleNavigate('/staff/activities')}>
                <ListItemIcon>
                  <ActivityIcon />
                </ListItemIcon>
                <ListItemText
                  primary={t('activities.myActivities')}
                  secondary={t('nav.staff')}
                />
              </ListItemButton>
            </ListItem>
          </>
        )}

        {isParent && (
          <>
            <Divider sx={{ my: 1 }} />
            <ListItem disablePadding>
              <ListItemButton onClick={() => handleNavigate('/parent/today-activities')}>
                <ListItemIcon>
                  <TodayIcon />
                </ListItemIcon>
                <ListItemText
                  primary={t('pickup.todayActivities')}
                  secondary={t('nav.parent')}
                />
              </ListItemButton>
            </ListItem>
            <ListItem disablePadding>
              <ListItemButton onClick={() => handleNavigate('/parent/children')}>
                <ListItemIcon>
                  <ChildIcon />
                </ListItemIcon>
                <ListItemText
                  primary={t('children.title')}
                  secondary={t('nav.parent')}
                />
              </ListItemButton>
            </ListItem>
          </>
        )}
      </List>
      <Divider />
      <List>
        <ListItem disablePadding>
          <ListItemButton onClick={() => handleNavigate('/account')}>
            <ListItemIcon>
              <AccountIcon />
            </ListItemIcon>
            <ListItemText primary={t('account.title')} />
          </ListItemButton>
        </ListItem>
        <ListItem disablePadding>
          <ListItemButton onClick={handleLogout}>
            <ListItemIcon>
              <LogoutIcon />
            </ListItemIcon>
            <ListItemText primary={t('auth.logout')} />
          </ListItemButton>
        </ListItem>
      </List>
    </Box>
  );

  return (
    <>
      <AppBar
        position="static"
        sx={{
          borderRadius: 0,
          boxShadow: 2
        }}
      >
        <Toolbar>
          <IconButton
            color="inherit"
            aria-label="open menu"
            edge="start"
            onClick={handleDrawerToggle}
            sx={{ mr: 2 }}
          >
            <MenuIcon />
          </IconButton>
          <Typography variant="h6" component="div" sx={{ flexGrow: 1 }}>
            {title || t('app.name')}
          </Typography>
          <LanguageSwitcher />
        </Toolbar>
      </AppBar>

      <Drawer
        anchor="left"
        open={drawerOpen}
        onClose={handleDrawerToggle}
      >
        {drawerContent}
      </Drawer>
    </>
  );
};

export default NavigationBar;
