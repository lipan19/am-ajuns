import React, { useState } from 'react';
import {
  Container,
  Box,
  Typography,
  Paper,
  TextField,
  Button,
  Alert,
  Chip,
  Divider,
  CircularProgress,
  MenuItem,
  Select,
  FormControl,
  InputLabel,
} from '@mui/material';
import {
  Person as PersonIcon,
  Lock as LockIcon,
  Save as SaveIcon,
} from '@mui/icons-material';
import { useTranslation } from 'react-i18next';
import { useAuth } from '../contexts/AuthContext';
import NavigationBar from '../components/NavigationBar';
import { accountService } from '../services/account.service';

const Account: React.FC = () => {
  const { t } = useTranslation();
  const { user, updateUser } = useAuth();

  // Profile state
  const [firstName, setFirstName] = useState(user?.firstName || '');
  const [lastName, setLastName] = useState(user?.lastName || '');
  const [email, setEmail] = useState(user?.email || '');
  const [phoneNumber, setPhoneNumber] = useState(user?.phone || '');
  const [locale, setLocale] = useState(user?.locale || 'en');

  // Password state
  const [currentPassword, setCurrentPassword] = useState('');
  const [newPassword, setNewPassword] = useState('');
  const [confirmPassword, setConfirmPassword] = useState('');

  // UI state
  const [profileLoading, setProfileLoading] = useState(false);
  const [passwordLoading, setPasswordLoading] = useState(false);
  const [profileSuccess, setProfileSuccess] = useState(false);
  const [passwordSuccess, setPasswordSuccess] = useState(false);
  const [profileError, setProfileError] = useState<string | null>(null);
  const [passwordError, setPasswordError] = useState<string | null>(null);

  const getRoleDisplay = (roles: string[] | undefined) => {
    if (!roles) return '';

    const roleMap: Record<string, string> = {
      'ROLE_ADMIN': t('roles.admin'),
      'ROLE_ORGANIZATION_ADMIN': t('roles.organizationAdmin'),
      'ROLE_STAFF': t('roles.staff'),
      'ROLE_PARENT': t('roles.parent'),
    };

    return roles
      .filter(role => role !== 'ROLE_USER')
      .map(role => roleMap[role] || role)
      .join(', ');
  };

  const getRoleColor = (roles: string[] | undefined): "primary" | "secondary" | "info" | "warning" => {
    if (!roles) return 'primary';
    if (roles.includes('ROLE_ADMIN')) return 'primary';
    if (roles.includes('ROLE_ORGANIZATION_ADMIN')) return 'secondary';
    if (roles.includes('ROLE_STAFF')) return 'info';
    if (roles.includes('ROLE_PARENT')) return 'warning';
    return 'primary';
  };

  const handleProfileSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setProfileLoading(true);
    setProfileError(null);
    setProfileSuccess(false);

    try {
      const updatedUser = await accountService.updateProfile({
        firstName,
        lastName,
        email,
        phoneNumber,
        locale,
      });

      updateUser(updatedUser);
      setProfileSuccess(true);

      // Hide success message after 3 seconds
      setTimeout(() => setProfileSuccess(false), 3000);
    } catch (err: unknown) {
      console.error('Failed to update profile:', err);
      const error = err as { response?: { data?: { message?: string } } };
      setProfileError(error.response?.data?.message || t('account.updateProfileError'));
    } finally {
      setProfileLoading(false);
    }
  };

  const handlePasswordSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setPasswordLoading(true);
    setPasswordError(null);
    setPasswordSuccess(false);

    // Validate passwords match
    if (newPassword !== confirmPassword) {
      setPasswordError(t('account.passwordsDoNotMatch'));
      setPasswordLoading(false);
      return;
    }

    // Validate password length
    if (newPassword.length < 6) {
      setPasswordError(t('account.passwordTooShort'));
      setPasswordLoading(false);
      return;
    }

    try {
      await accountService.changePassword({
        currentPassword,
        newPassword,
      });

      setPasswordSuccess(true);
      setCurrentPassword('');
      setNewPassword('');
      setConfirmPassword('');

      // Hide success message after 3 seconds
      setTimeout(() => setPasswordSuccess(false), 3000);
    } catch (err: unknown) {
      console.error('Failed to change password:', err);
      const error = err as { response?: { data?: { message?: string } } };
      setPasswordError(error.response?.data?.message || t('account.changePasswordError'));
    } finally {
      setPasswordLoading(false);
    }
  };

  console.log('user', user);

  return (
    <Box sx={{ flexGrow: 1, bgcolor: 'grey.50', minHeight: '100vh' }}>
      <NavigationBar title={t('account.title')} />

      <Container maxWidth="md" sx={{ mt: 4, mb: 4 }}>
        {/* User Role Display */}
        <Paper elevation={2} sx={{ p: 3, mb: 3 }}>
          <Box sx={{ display: 'flex', alignItems: 'center', gap: 2 }}>
            <PersonIcon sx={{ fontSize: 40, color: 'text.secondary' }} />
            <Box sx={{ flexGrow: 1 }}>
              <Typography variant="h6" gutterBottom>
                {user?.firstName} {user?.lastName}
              </Typography>
              <Chip
                label={getRoleDisplay(user?.roles)}
                color={getRoleColor(user?.roles)}
                size="medium"
              />
            </Box>
          </Box>
        </Paper>

        {/* Profile Information */}
        <Paper elevation={2} sx={{ p: 3, mb: 3 }}>
          <Box sx={{ display: 'flex', alignItems: 'center', gap: 2, mb: 3 }}>
            <PersonIcon color="primary" />
            <Typography variant="h6">
              {t('account.profileInformation')}
            </Typography>
          </Box>

          {profileSuccess && (
            <Alert severity="success" sx={{ mb: 3 }}>
              {t('account.profileUpdated')}
            </Alert>
          )}

          {profileError && (
            <Alert severity="error" sx={{ mb: 3 }} onClose={() => setProfileError(null)}>
              {profileError}
            </Alert>
          )}

          <form onSubmit={handleProfileSubmit}>
            <Box sx={{ display: 'flex', flexDirection: 'column', gap: 2 }}>
              <Box sx={{ display: 'grid', gridTemplateColumns: { xs: '1fr', md: '1fr 1fr' }, gap: 2 }}>
                <TextField
                  fullWidth
                  label={t('auth.firstName')}
                  value={firstName}
                  onChange={(e) => setFirstName(e.target.value)}
                  required
                  disabled={profileLoading}
                />
                <TextField
                  fullWidth
                  label={t('auth.lastName')}
                  value={lastName}
                  onChange={(e) => setLastName(e.target.value)}
                  required
                  disabled={profileLoading}
                />
                <TextField
                  fullWidth
                  type="email"
                  label={t('auth.email')}
                  value={email}
                  onChange={(e) => setEmail(e.target.value)}
                  required
                  disabled={profileLoading}
                />
                <TextField
                  fullWidth
                  type="tel"
                  label={t('account.phoneNumber')}
                  value={phoneNumber}
                  onChange={(e) => setPhoneNumber(e.target.value)}
                  disabled={profileLoading}
                />
                <Box sx={{ gridColumn: { xs: '1', md: 'span 2' } }}>
                  <FormControl fullWidth>
                    <InputLabel id="locale-label">{t('account.defaultLanguage')}</InputLabel>
                    <Select
                      labelId="locale-label"
                      value={locale}
                      label={t('account.defaultLanguage')}
                      onChange={(e) => setLocale(e.target.value)}
                      disabled={profileLoading}
                    >
                      <MenuItem value="en">English</MenuItem>
                      <MenuItem value="ro">Română</MenuItem>
                    </Select>
                  </FormControl>
                  <Typography variant="caption" color="text.secondary" sx={{ mt: 0.5, display: 'block' }}>
                    {t('account.languageDescription')}
                  </Typography>
                </Box>
              </Box>
              <Button
                type="submit"
                variant="contained"
                color="primary"
                fullWidth
                startIcon={profileLoading ? <CircularProgress size={20} color="inherit" /> : <SaveIcon />}
                disabled={profileLoading}
                size="large"
              >
                {t('common.save')}
              </Button>
            </Box>
          </form>
        </Paper>

        {/* Change Password */}
        <Paper elevation={2} sx={{ p: 3 }}>
          <Box sx={{ display: 'flex', alignItems: 'center', gap: 2, mb: 3 }}>
            <LockIcon color="primary" />
            <Typography variant="h6">
              {t('account.changePassword')}
            </Typography>
          </Box>

          {passwordSuccess && (
            <Alert severity="success" sx={{ mb: 3 }}>
              {t('account.passwordChanged')}
            </Alert>
          )}

          {passwordError && (
            <Alert severity="error" sx={{ mb: 3 }} onClose={() => setPasswordError(null)}>
              {passwordError}
            </Alert>
          )}

          <form onSubmit={handlePasswordSubmit}>
            <Box sx={{ display: 'flex', flexDirection: 'column', gap: 2 }}>
              <TextField
                fullWidth
                type="password"
                label={t('account.currentPassword')}
                value={currentPassword}
                onChange={(e) => setCurrentPassword(e.target.value)}
                required
                disabled={passwordLoading}
              />
              <Divider />
              <Box sx={{ display: 'grid', gridTemplateColumns: { xs: '1fr', md: '1fr 1fr' }, gap: 2 }}>
                <TextField
                  fullWidth
                  type="password"
                  label={t('account.newPassword')}
                  value={newPassword}
                  onChange={(e) => setNewPassword(e.target.value)}
                  required
                  disabled={passwordLoading}
                  helperText={t('account.passwordMinLength')}
                />
                <TextField
                  fullWidth
                  type="password"
                  label={t('account.confirmNewPassword')}
                  value={confirmPassword}
                  onChange={(e) => setConfirmPassword(e.target.value)}
                  required
                  disabled={passwordLoading}
                />
              </Box>
              <Button
                type="submit"
                variant="contained"
                color="primary"
                fullWidth
                startIcon={passwordLoading ? <CircularProgress size={20} color="inherit" /> : <LockIcon />}
                disabled={passwordLoading}
                size="large"
              >
                {t('account.changePassword')}
              </Button>
            </Box>
          </form>
        </Paper>
      </Container>
    </Box>
  );
};

export default Account;
