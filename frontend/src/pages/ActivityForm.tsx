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
  Switch,
  FormControlLabel,
  Autocomplete,
  Chip,
} from '@mui/material';
import {
  ArrowBack as ArrowBackIcon,
  Save as SaveIcon,
  Logout as LogoutIcon,
} from '@mui/icons-material';
import { useTranslation } from 'react-i18next';
import { useAuth } from '../contexts/AuthContext';
import LanguageSwitcher from '../components/LanguageSwitcher';
import { activityService } from '../services/activity.service';
import { organizationService } from '../services/organization.service';
import type { CreateActivityRequest, UpdateActivityRequest, StaffUser } from '../services/activity.service';

const ActivityForm: React.FC = () => {
  const { t } = useTranslation();
  const { logout } = useAuth();
  const navigate = useNavigate();
  const { organizationId, id } = useParams<{ organizationId: string; id?: string }>();
  
  const isEditMode = Boolean(id);
  
  const [formData, setFormData] = useState<CreateActivityRequest>({
    name: '',
    description: '',
    location: '',
    organizationId: organizationId || '',
    isActive: true,
  });
  
  const [organizationName, setOrganizationName] = useState<string>('');
  const [loading, setLoading] = useState(false);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [errors, setErrors] = useState<Record<string, string>>({});
  
  // Staff assignment state
  const [staffUsers, setStaffUsers] = useState<StaffUser[]>([]);
  const [selectedStaff, setSelectedStaff] = useState<StaffUser[]>([]);
  const [loadingStaff, setLoadingStaff] = useState(false);
  const [staffSearchTimer, setStaffSearchTimer] = useState<number | null>(null);

  useEffect(() => {
    if (organizationId) {
      loadOrganization();
    }
    if (isEditMode && id && organizationId) {
      loadActivity(id);
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [id, organizationId, isEditMode]);

  const loadOrganization = async () => {
    try {
      const org = await organizationService.getById(organizationId!);
      setOrganizationName(org.name);
    } catch (err: unknown) {
      console.error('Failed to load organization:', err);
    }
  };

  const loadActivity = async (activityId: string) => {
    try {
      setLoading(true);
      const activity = await activityService.getById(organizationId!, activityId);
      setFormData({
        name: activity.name,
        description: activity.description || '',
        location: activity.location || '',
        organizationId: organizationId!,
        isActive: activity.isActive,
      });
      
      // Load assigned staff
      if (activity.staffAssignments && activity.staffAssignments.length > 0) {
        const assignedStaff: StaffUser[] = activity.staffAssignments.map(assignment => ({
          id: assignment.staff.id,
          email: assignment.staff.email,
          firstName: assignment.staff.firstName,
          lastName: assignment.staff.lastName,
          fullName: `${assignment.staff.firstName} ${assignment.staff.lastName}`,
        }));
        setSelectedStaff(assignedStaff);
      }
    } catch (err: unknown) {
      console.error('Failed to load activity:', err);
      const error = err as { response?: { data?: { message?: string } } };
      setError(error.response?.data?.message || t('activities.loadError'));
    } finally {
      setLoading(false);
    }
  };

  const loadStaffUsers = async (searchQuery: string = '') => {
    try {
      setLoadingStaff(true);
      const users = await activityService.searchStaffUsers(searchQuery);
      setStaffUsers(users);
    } catch (err: unknown) {
      console.error('Failed to load staff users:', err);
    } finally {
      setLoadingStaff(false);
    }
  };

  const handleStaffSearch = (searchValue: string) => {
    // Clear previous timer
    if (staffSearchTimer) {
      clearTimeout(staffSearchTimer);
    }
    
    // Debounce the search
    const timer = setTimeout(() => {
      loadStaffUsers(searchValue);
    }, 300);
    
    setStaffSearchTimer(timer);
  };

  // Cleanup timer on unmount
  useEffect(() => {
    return () => {
      if (staffSearchTimer) {
        clearTimeout(staffSearchTimer);
      }
    };
  }, [staffSearchTimer]);

  const handleLogout = async () => {
    await logout();
    navigate('/login');
  };

  const handleBack = () => {
    navigate(`/admin/organizations/${organizationId}/activities`);
  };

  const handleChange = (e: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement>) => {
    const { name, value } = e.target;
    setFormData(prev => ({
      ...prev,
      [name]: value,
    }));
    // Clear error for this field
    if (errors[name]) {
      setErrors(prev => {
        const newErrors = { ...prev };
        delete newErrors[name];
        return newErrors;
      });
    }
  };

  const handleSwitchChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    setFormData(prev => ({
      ...prev,
      isActive: e.target.checked,
    }));
  };

  const validate = (): boolean => {
    const newErrors: Record<string, string> = {};

    if (!formData.name.trim()) {
      newErrors.name = t('activities.form.required');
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

      let activityId = id;

      if (isEditMode && id) {
        const updateData: UpdateActivityRequest = {
          name: formData.name,
          description: formData.description || undefined,
          location: formData.location || undefined,
          isActive: formData.isActive,
        };
        await activityService.update(organizationId!, id, updateData);
      } else {
        const createdActivity = await activityService.create(organizationId!, formData);
        activityId = createdActivity.id;
      }

      // Handle staff assignments if there are any selected
      if (selectedStaff.length > 0 && activityId) {
        const staffIds = selectedStaff.map(staff => staff.id);
        await activityService.assignStaff(organizationId!, activityId, staffIds);
      }

      navigate(`/admin/organizations/${organizationId}/activities`);
    } catch (err: unknown) {
      console.error('Failed to save activity:', err);
      const error = err as { response?: { data?: { message?: string; errors?: Record<string, string> } } };
      
      if (error.response?.data?.errors) {
        setErrors(error.response.data.errors);
      }
      
      setError(
        error.response?.data?.message || 
        (isEditMode ? t('activities.updateError') : t('activities.createError'))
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
          <Box sx={{ flexGrow: 1 }}>
            <Typography variant="h6" component="div">
              {isEditMode ? t('activities.editActivity') : t('activities.addActivity')}
            </Typography>
            {organizationName && (
              <Typography variant="caption" component="div">
                {organizationName}
              </Typography>
            )}
          </Box>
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
        <Paper sx={{ p: 4 }}>
          <Typography variant="h5" component="h2" gutterBottom>
            {isEditMode ? t('activities.editActivity') : t('activities.addActivity')}
          </Typography>

          {error && (
            <Alert severity="error" sx={{ mb: 3 }} onClose={() => setError(null)}>
              {error}
            </Alert>
          )}

          {loading ? (
            <Box sx={{ display: 'flex', justifyContent: 'center', py: 8 }}>
              <CircularProgress />
            </Box>
          ) : (
            <Box component="form" onSubmit={handleSubmit} sx={{ mt: 3 }}>
              <TextField
                margin="normal"
                required
                fullWidth
                id="name"
                label={t('activities.form.name')}
                name="name"
                value={formData.name}
                onChange={handleChange}
                error={!!errors.name}
                helperText={errors.name || t('activities.form.nameHelperText')}
                disabled={saving}
              />

              <TextField
                margin="normal"
                fullWidth
                id="description"
                label={t('activities.form.description')}
                name="description"
                multiline
                rows={4}
                value={formData.description}
                onChange={handleChange}
                error={!!errors.description}
                helperText={errors.description || t('activities.form.descriptionHelperText')}
                disabled={saving}
              />

              <TextField
                margin="normal"
                fullWidth
                id="location"
                label={t('activities.form.location')}
                name="location"
                value={formData.location}
                onChange={handleChange}
                error={!!errors.location}
                helperText={errors.location || t('activities.form.locationHelperText')}
                disabled={saving}
              />

              {/* Staff Assignment */}
              <Autocomplete
                multiple
                id="staff-select"
                options={staffUsers}
                getOptionLabel={(option) => option.fullName || `${option.firstName} ${option.lastName}`}
                value={selectedStaff}
                onChange={(_event, newValue) => {
                  setSelectedStaff(newValue);
                }}
                onInputChange={(_event, value) => {
                  handleStaffSearch(value);
                }}
                filterOptions={(x) => x} // Disable local filtering, use server-side search
                isOptionEqualToValue={(option, value) => option.id === value.id}
                renderInput={(params) => (
                  <TextField
                    {...params}
                    margin="normal"
                    label={t('activities.form.staff')}
                    helperText={t('activities.form.staffHelperText')}
                    InputProps={{
                      ...params.InputProps,
                      endAdornment: (
                        <>
                          {loadingStaff ? <CircularProgress color="inherit" size={20} /> : null}
                          {params.InputProps.endAdornment}
                        </>
                      ),
                    }}
                  />
                )}
                renderTags={(value, getTagProps) =>
                  value.map((option, index) => (
                    <Chip
                      {...getTagProps({ index })}
                      key={option.id}
                      label={option.fullName}
                      disabled={saving}
                    />
                  ))
                }
                renderOption={(props, option) => (
                  <li {...props} key={option.id}>
                    <Box>
                      <Typography variant="body1">{option.fullName}</Typography>
                      <Typography variant="body2" color="text.secondary">
                        {option.email}
                        {option.phone && ` • ${option.phone}`}
                      </Typography>
                    </Box>
                  </li>
                )}
                loading={loadingStaff}
                loadingText={t('common.loading')}
                noOptionsText={t('common.noResults')}
                disabled={saving}
                sx={{ mt: 2 }}
              />

              <FormControlLabel
                control={
                  <Switch
                    checked={formData.isActive}
                    onChange={handleSwitchChange}
                    disabled={saving}
                  />
                }
                label={t('activities.form.isActive')}
                sx={{ mt: 2 }}
              />

              <Box sx={{ display: 'flex', gap: 2, mt: 4 }}>
                <Button
                  onClick={handleBack}
                  disabled={saving}
                  variant="outlined"
                  fullWidth
                >
                  {t('common.cancel')}
                </Button>
                <Button
                  type="submit"
                  variant="contained"
                  disabled={saving}
                  startIcon={saving ? <CircularProgress size={20} /> : <SaveIcon />}
                  fullWidth
                >
                  {saving ? t('common.saving') : t('common.save')}
                </Button>
              </Box>
            </Box>
          )}
        </Paper>
      </Container>
    </Box>
  );
};

export default ActivityForm;

