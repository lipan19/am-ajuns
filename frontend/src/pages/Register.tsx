import React, { useState } from 'react';
import { useNavigate, Link as RouterLink } from 'react-router-dom';
import {
  Container,
  Box,
  Paper,
  Typography,
  TextField,
  Button,
  Link,
  Alert,
  FormControl,
  InputLabel,
  Select,
  MenuItem,
  Stack,
  type SelectChangeEvent,
} from '@mui/material';
import { useTranslation } from 'react-i18next';
import { useAuth } from '../contexts/AuthContext';
import LanguageSwitcher from '../components/LanguageSwitcher';

const Register: React.FC = () => {
  const { t } = useTranslation();
  const { register } = useAuth();
  const navigate = useNavigate();
  const [formData, setFormData] = useState({
    email: '',
    password: '',
    firstName: '',
    lastName: '',
    phone: '',
    locale: localStorage.getItem('locale') || 'en',
    role: 'ROLE_PARENT' as 'ROLE_PARENT' | 'ROLE_STAFF' | 'ROLE_ORGANIZATION_ADMIN',
  });
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(false);

  const handleTextChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const { name, value } = e.target;
    setFormData(prev => ({
      ...prev,
      [name]: value,
    }));
  };

  const handleSelectChange = (e: SelectChangeEvent<'ROLE_PARENT' | 'ROLE_STAFF' | 'ROLE_ORGANIZATION_ADMIN'>) => {
    setFormData(prev => ({
      ...prev,
      role: e.target.value as 'ROLE_PARENT' | 'ROLE_STAFF' | 'ROLE_ORGANIZATION_ADMIN',
    }));
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setError('');
    setLoading(true);

    try {
      await register(formData);
      navigate('/dashboard');
    } catch (err) {
      const errorMessage = err instanceof Error ? err.message : t('auth.registerError');
      setError(errorMessage);
    } finally {
      setLoading(false);
    }
  };

  return (
    <Box
      sx={{
        minHeight: '100vh',
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'center',
        bgcolor: 'background.default',
        py: 4,
        position: 'relative',
      }}
    >
      <Box sx={{ position: 'absolute', top: 16, right: 16 }}>
        <LanguageSwitcher />
      </Box>

      <Container component="main" maxWidth="sm">
        <Paper elevation={3} sx={{ p: 4, width: '100%' }}>
          <Typography component="h1" variant="h4" align="center" gutterBottom>
            {t('app.name')}
          </Typography>
          <Typography variant="body2" align="center" color="text.secondary" gutterBottom>
            {t('app.tagline')}
          </Typography>
          <Typography component="h2" variant="h5" align="center" sx={{ mt: 3, mb: 2 }}>
            {t('auth.registerTitle')}
          </Typography>

          {error && (
            <Alert severity="error" sx={{ mb: 2 }}>
              {error}
            </Alert>
          )}

          <Box component="form" onSubmit={handleSubmit} noValidate>
            <Stack spacing={2}>
              <Stack direction="row" spacing={2}>
                <TextField
                  required
                  fullWidth
                  id="firstName"
                  label={t('auth.firstName')}
                  name="firstName"
                  autoComplete="given-name"
                  value={formData.firstName}
                  onChange={handleTextChange}
                />
                <TextField
                  required
                  fullWidth
                  id="lastName"
                  label={t('auth.lastName')}
                  name="lastName"
                  autoComplete="family-name"
                  value={formData.lastName}
                  onChange={handleTextChange}
                />
              </Stack>
              <TextField
                required
                fullWidth
                id="email"
                label={t('auth.email')}
                name="email"
                autoComplete="email"
                value={formData.email}
                onChange={handleTextChange}
              />
              <TextField
                fullWidth
                id="phone"
                label={t('auth.phone')}
                name="phone"
                autoComplete="tel"
                value={formData.phone}
                onChange={handleTextChange}
              />
              <TextField
                required
                fullWidth
                name="password"
                label={t('auth.password')}
                type="password"
                id="password"
                autoComplete="new-password"
                value={formData.password}
                onChange={handleTextChange}
              />
              <FormControl fullWidth required>
                <InputLabel id="role-label">{t('auth.role')}</InputLabel>
                <Select
                  labelId="role-label"
                  id="role"
                  name="role"
                  value={formData.role}
                  label={t('auth.role')}
                  onChange={handleSelectChange}
                >
                  <MenuItem value="ROLE_PARENT">{t('auth.parent')}</MenuItem>
                  <MenuItem value="ROLE_STAFF">{t('auth.staff')}</MenuItem>
                  <MenuItem value="ROLE_ORGANIZATION_ADMIN">{t('auth.organizationAdmin')}</MenuItem>
                </Select>
              </FormControl>
            </Stack>
            <Button
              type="submit"
              fullWidth
              variant="contained"
              sx={{ mt: 3, mb: 2 }}
              disabled={loading}
            >
              {loading ? t('common.loading') : t('auth.registerButton')}
            </Button>
            <Box sx={{ textAlign: 'center' }}>
              <Typography variant="body2">
                {t('auth.hasAccount')}{' '}
                <Link component={RouterLink} to="/login" variant="body2">
                  {t('auth.signInLink')}
                </Link>
              </Typography>
            </Box>
          </Box>
        </Paper>
      </Container>
    </Box>
  );
};

export default Register;
