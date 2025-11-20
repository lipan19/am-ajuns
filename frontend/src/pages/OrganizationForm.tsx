import React, { useEffect, useState } from 'react';
import { useNavigate, useParams } from 'react-router-dom';
import {
  Container,
  Box,
  Typography,
  Paper,
  TextField,
  Button,
  AppBar,
  Toolbar,
  IconButton,
  CircularProgress,
  Alert,
  Autocomplete,
} from '@mui/material';
import {
  ArrowBack as ArrowBackIcon,
  Save as SaveIcon,
  Logout as LogoutIcon,
} from '@mui/icons-material';
import { useTranslation } from 'react-i18next';
import { useAuth } from '../contexts/AuthContext';
import LanguageSwitcher from '../components/LanguageSwitcher';
import { organizationService } from '../services/organization.service';
import type { CreateOrganizationRequest, UpdateOrganizationRequest, AdminUser } from '../services/organization.service';

const OrganizationForm: React.FC = () => {
  const { t } = useTranslation();
  const { user, logout } = useAuth();
  const navigate = useNavigate();
  const { id } = useParams<{ id: string }>();
  const isEditMode = Boolean(id); // If there's an id in the URL, we're in edit mode
  const isGeneralAdmin = user?.roles?.includes('ROLE_ADMIN');
  const isOrgAdmin = user?.roles?.includes('ROLE_ORGANIZATION_ADMIN');

  const [loading, setLoading] = useState(isEditMode);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [success, setSuccess] = useState<string | null>(null);

  const [formData, setFormData] = useState({
    name: '',
    address: '',
    phone: '',
    email: '',
  });

  const [errors, setErrors] = useState<Record<string, string>>({});
  
  // Admin selection (only for general admins)
  const [adminUsers, setAdminUsers] = useState<AdminUser[]>([]);
  const [selectedAdmin, setSelectedAdmin] = useState<AdminUser | null>(null);
  const [loadingAdmins, setLoadingAdmins] = useState(false);
  const [searchTimer, setSearchTimer] = useState<number | null>(null);

  useEffect(() => {
    if (isEditMode && id) {
      loadOrganization(id);
    }
    
    // Load admin users if user is general admin
    if (isGeneralAdmin) {
      loadAdminUsers();
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [id, isEditMode, isGeneralAdmin]);

  // Cleanup timer on unmount
  useEffect(() => {
    return () => {
      if (searchTimer) {
        clearTimeout(searchTimer);
      }
    };
  }, [searchTimer]);

  const loadOrganization = async (orgId: string) => {
    try {
      setLoading(true);
      const org = await organizationService.getById(orgId);
      setFormData({
        name: org.name,
        address: org.address || '',
        phone: org.phone || '',
        email: org.email || '',
      });
      
      // Set selected admin if in edit mode and user is general admin
      if (isGeneralAdmin && org.admin) {
        setSelectedAdmin({
          id: org.admin.id,
          email: org.admin.email,
          firstName: org.admin.firstName,
          lastName: org.admin.lastName,
          fullName: `${org.admin.firstName} ${org.admin.lastName}`,
          roles: org.admin.roles,
        });
      }
    } catch (err: unknown) {
      console.error('Failed to load organization:', err);
      const error = err as { response?: { data?: { message?: string } } };
      setError(error.response?.data?.message || t('organizations.loadError'));
    } finally {
      setLoading(false);
    }
  };

  const loadAdminUsers = async (searchQuery: string = '') => {
    try {
      setLoadingAdmins(true);
      const users = await organizationService.searchAdminUsers(searchQuery);
      setAdminUsers(users);
      
      // If not in edit mode and user is general admin, pre-select current user
      if (!isEditMode && user && !searchQuery) {
        const currentUserAsAdmin = users.find(u => u.id === user.id);
        if (currentUserAsAdmin) {
          setSelectedAdmin(currentUserAsAdmin);
        }
      }
    } catch (err: unknown) {
      console.error('Failed to load admin users:', err);
      // Don't show error to user, just log it
    } finally {
      setLoadingAdmins(false);
    }
  };

  const handleAdminSearch = (searchValue: string) => {
    // Clear previous timer
    if (searchTimer) {
      clearTimeout(searchTimer);
    }
    
    // Debounce the search to avoid too many API calls
    const timer = setTimeout(() => {
      loadAdminUsers(searchValue);
    }, 300);
    
    setSearchTimer(timer);
  };

  const handleLogout = async () => {
    await logout();
    navigate('/login');
  };

  const handleBack = () => {
    navigate('/admin/organizations');
  };

  const handleChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const { name, value } = e.target;
    setFormData((prev) => ({
      ...prev,
      [name]: value,
    }));
    // Clear error for this field
    if (errors[name]) {
      setErrors((prev) => {
        const newErrors = { ...prev };
        delete newErrors[name];
        return newErrors;
      });
    }
  };

  const validate = (): boolean => {
    const newErrors: Record<string, string> = {};

    if (!formData.name.trim()) {
      newErrors.name = t('organizations.required');
    } else if (formData.name.trim().length < 2) {
      newErrors.name = t('auth.required');
    }

    if (formData.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(formData.email)) {
      newErrors.email = t('auth.invalidEmail');
    }

    setErrors(newErrors);
    return Object.keys(newErrors).length === 0;
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();

    if (!validate()) {
      return;
    }

    try {
      setSaving(true);
      setError(null);
      setSuccess(null);

      if (isEditMode && id) {
        // Update existing organization
        const updateData: UpdateOrganizationRequest = {
          name: formData.name,
          address: formData.address || undefined,
          phone: formData.phone || undefined,
          email: formData.email || undefined,
          // General admins can change admin, org admins cannot
          adminId: isGeneralAdmin && selectedAdmin ? selectedAdmin.id : undefined,
        };
        await organizationService.update(id, updateData);
        setSuccess(t('organizations.updateSuccess'));
        // Navigate back after a short delay
        setTimeout(() => navigate('/admin/organizations'), 1500);
      } else {
        // Create new organization
        // Determine adminId based on role
        let adminId: string;
        if (isGeneralAdmin && selectedAdmin) {
          adminId = selectedAdmin.id;
        } else if (user?.id) {
          adminId = user.id;
        } else {
          setError('Admin user not selected');
          return;
        }

        const createData: CreateOrganizationRequest = {
          name: formData.name,
          address: formData.address || undefined,
          phone: formData.phone || undefined,
          email: formData.email || undefined,
          adminId: adminId,
        };
        await organizationService.create(createData);
        setSuccess(t('organizations.createSuccess'));
        // Navigate back after a short delay
        setTimeout(() => navigate('/admin/organizations'), 1500);
      }
    } catch (err: unknown) {
      console.error('Failed to save organization:', err);
      const error = err as { response?: { data?: { message?: string; errors?: Record<string, string> } } };
      
      // Handle validation errors from backend
      if (error.response?.data?.errors) {
        const backendErrors: Record<string, string> = {};
        Object.entries(error.response.data.errors).forEach(([key, value]) => {
          backendErrors[key] = value as string;
        });
        setErrors(backendErrors);
      }
      
      setError(
        error.response?.data?.message ||
        (isEditMode ? t('organizations.updateError') : t('organizations.createError'))
      );
    } finally {
      setSaving(false);
    }
  };

  return (
    <Box sx={{ flexGrow: 1 }}>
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
            {isEditMode ? t('organizations.editOrganization') : t('organizations.addOrganization')}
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

      <Container maxWidth="md" sx={{ mt: 4, mb: 4 }}>
        <Paper elevation={2} sx={{ p: 4 }}>
          <Typography variant="h4" gutterBottom>
            {isEditMode ? t('organizations.editOrganization') : t('organizations.addOrganization')}
          </Typography>

          {error && (
            <Alert severity="error" sx={{ mb: 3 }} onClose={() => setError(null)}>
              {error}
            </Alert>
          )}

          {success && (
            <Alert severity="success" sx={{ mb: 3 }}>
              {success}
            </Alert>
          )}

          {loading ? (
            <Box sx={{ display: 'flex', justifyContent: 'center', py: 8 }}>
              <CircularProgress />
            </Box>
          ) : (
            <Box component="form" onSubmit={handleSubmit} noValidate>
              <TextField
                margin="normal"
                required
                fullWidth
                id="name"
                label={t('organizations.name')}
                name="name"
                autoComplete="organization"
                autoFocus
                value={formData.name}
                onChange={handleChange}
                error={!!errors.name}
                helperText={errors.name}
                placeholder={t('organizations.namePlaceholder')}
              />

              <TextField
                margin="normal"
                fullWidth
                id="address"
                label={t('organizations.address')}
                name="address"
                autoComplete="street-address"
                multiline
                rows={2}
                value={formData.address}
                onChange={handleChange}
                error={!!errors.address}
                helperText={errors.address}
                placeholder={t('organizations.addressPlaceholder')}
              />

              <TextField
                margin="normal"
                fullWidth
                id="phone"
                label={t('organizations.phone')}
                name="phone"
                autoComplete="tel"
                value={formData.phone}
                onChange={handleChange}
                error={!!errors.phone}
                helperText={errors.phone}
                placeholder={t('organizations.phonePlaceholder')}
              />

              <TextField
                margin="normal"
                fullWidth
                id="email"
                label={t('organizations.email')}
                name="email"
                autoComplete="email"
                type="email"
                value={formData.email}
                onChange={handleChange}
                error={!!errors.email}
                helperText={errors.email}
                placeholder={t('organizations.emailPlaceholder')}
              />

              {/* Admin selector - only for general admins */}
              {isGeneralAdmin && (
                <Autocomplete
                  options={adminUsers}
                  getOptionLabel={(option) => `${option.fullName} (${option.email})`}
                  value={selectedAdmin}
                  onChange={(_, newValue) => setSelectedAdmin(newValue)}
                  onInputChange={(_, value) => {
                    handleAdminSearch(value);
                  }}
                  loading={loadingAdmins}
                  filterOptions={(x) => x} // Disable local filtering, use server-side search
                  isOptionEqualToValue={(option, value) => option.id === value.id}
                  renderInput={(params) => (
                    <TextField
                      {...params}
                      margin="normal"
                      label={t('organizations.selectAdmin')}
                      required
                      error={!!errors.adminId}
                      helperText={errors.adminId || 'Type to search for administrators'}
                      InputProps={{
                        ...params.InputProps,
                        endAdornment: (
                          <>
                            {loadingAdmins ? <CircularProgress color="inherit" size={20} /> : null}
                            {params.InputProps.endAdornment}
                          </>
                        ),
                      }}
                    />
                  )}
                  renderOption={(props, option) => (
                    <Box component="li" {...props} key={option.id}>
                      <Box>
                        <Typography variant="body1">{option.fullName}</Typography>
                        <Typography variant="caption" color="text.secondary">
                          {option.email} - {option.roles.includes('ROLE_ADMIN') ? 'General Admin' : 'Organization Admin'}
                        </Typography>
                      </Box>
                    </Box>
                  )}
                />
              )}

              {/* Admin info - shown but not editable for organization admins */}
              {isOrgAdmin && !isGeneralAdmin && user && (
                <Box sx={{ mt: 2, p: 2, bgcolor: 'info.light', borderRadius: 1 }}>
                  <Typography variant="body2" color="text.secondary" gutterBottom>
                    <strong>{t('organizations.admin')}</strong>
                  </Typography>
                  <Typography variant="body1">
                    {user.firstName} {user.lastName}
                  </Typography>
                  <Typography variant="caption" color="text.secondary">
                    {user.email}
                  </Typography>
                  <Typography variant="caption" display="block" sx={{ mt: 1 }} color="text.secondary">
                    {t('common.organizationAdmin')} - You are the admin of this organization
                  </Typography>
                </Box>
              )}

              <Box sx={{ mt: 4, display: 'flex', gap: 2 }}>
                <Button
                  onClick={handleBack}
                  variant="outlined"
                  size="large"
                  disabled={saving}
                >
                  {t('common.cancel')}
                </Button>
                <Button
                  type="submit"
                  variant="contained"
                  size="large"
                  fullWidth
                  disabled={saving}
                  startIcon={saving ? <CircularProgress size={20} /> : <SaveIcon />}
                >
                  {saving ? t('common.loading') : t('common.save')}
                </Button>
              </Box>
            </Box>
          )}
        </Paper>
      </Container>
    </Box>
  );
};

export default OrganizationForm;

