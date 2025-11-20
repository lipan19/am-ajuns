import React, { useEffect, useState } from 'react';
import { useNavigate, useParams } from 'react-router-dom';
import {
  Container,
  Box,
  Typography,
  TextField,
  Button,
  Paper,
  AppBar,
  Toolbar,
  IconButton,
  CircularProgress,
  Alert,
  Divider,
  List,
  ListItem,
  ListItemText,
  ListItemSecondaryAction,
  Chip,
  Dialog,
  DialogTitle,
  DialogContent,
  DialogActions,
  FormControlLabel,
  Checkbox,
  MenuItem,
  Select,
  FormControl,
  InputLabel,
} from '@mui/material';
import {
  ArrowBack as ArrowBackIcon,
  Logout as LogoutIcon,
  Save as SaveIcon,
  Add as AddIcon,
  Delete as DeleteIcon,
} from '@mui/icons-material';
import { useTranslation } from 'react-i18next';
import { useAuth } from '../contexts/AuthContext';
import LanguageSwitcher from '../components/LanguageSwitcher';
import { childService } from '../services/child.service';
import type { Child, AddFamilyMemberRequest } from '../services/child.service';

const ChildForm: React.FC = () => {
  const { t } = useTranslation();
  const { logout } = useAuth();
  const navigate = useNavigate();
  const { id } = useParams<{ id: string }>();
  const isEditMode = Boolean(id && id !== 'new');

  const [loading, setLoading] = useState(isEditMode);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [child, setChild] = useState<Child | null>(null);
  
  // Form data
  const [firstName, setFirstName] = useState('');
  const [lastName, setLastName] = useState('');
  const [dateOfBirth, setDateOfBirth] = useState('');

  // Family member dialog
  const [familyMemberDialogOpen, setFamilyMemberDialogOpen] = useState(false);
  const [addingFamilyMember, setAddingFamilyMember] = useState(false);
  const [familyMemberEmail, setFamilyMemberEmail] = useState('');
  const [familyMemberRelationship, setFamilyMemberRelationship] = useState('PARENT');
  const [familyMemberCanPickup, setFamilyMemberCanPickup] = useState(true);

  const relationships = ['PARENT', 'GRANDPARENT', 'GUARDIAN', 'AUTHORIZED_PERSON', 'OTHER'];

  useEffect(() => {
    if (isEditMode && id) {
      loadChild(id);
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [id, isEditMode]);

  const loadChild = async (childId: string) => {
    try {
      setLoading(true);
      setError(null);
      const data = await childService.getById(childId);
      setChild(data);
      setFirstName(data.firstName);
      setLastName(data.lastName);
      // Format date for input (YYYY-MM-DD)
      const date = new Date(data.dateOfBirth);
      setDateOfBirth(date.toISOString().split('T')[0]);
    } catch (err: unknown) {
      console.error('Failed to load child:', err);
      const error = err as { response?: { data?: { message?: string } } };
      setError(error.response?.data?.message || t('children.loadError'));
    } finally {
      setLoading(false);
    }
  };

  const handleLogout = async () => {
    await logout();
    navigate('/login');
  };

  const handleBack = () => {
    navigate('/parent/children');
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    
    if (!firstName || !lastName || !dateOfBirth) {
      setError(t('children.form.required'));
      return;
    }

    try {
      setSaving(true);
      setError(null);

      if (isEditMode && id) {
        await childService.update(id, {
          firstName,
          lastName,
          dateOfBirth,
        });
        setError(null);
        // Reload child data
        await loadChild(id);
      } else {
        await childService.create({
          firstName,
          lastName,
          dateOfBirth,
        });
        navigate('/parent/children');
      }
    } catch (err: unknown) {
      console.error('Failed to save child:', err);
      const error = err as { response?: { data?: { message?: string } } };
      setError(error.response?.data?.message || (isEditMode ? t('children.updateError') : t('children.createError')));
    } finally {
      setSaving(false);
    }
  };

  const handleAddFamilyMember = async () => {
    if (!familyMemberEmail || !familyMemberRelationship || !child) {
      return;
    }

    try {
      setAddingFamilyMember(true);
      setError(null);

      const request: AddFamilyMemberRequest = {
        email: familyMemberEmail,
        relationship: familyMemberRelationship,
        canPickup: familyMemberCanPickup,
      };

      await childService.addFamilyMember(child.id, request);
      
      // Reload child data
      await loadChild(child.id);
      
      // Close dialog and reset form
      setFamilyMemberDialogOpen(false);
      setFamilyMemberEmail('');
      setFamilyMemberRelationship('PARENT');
      setFamilyMemberCanPickup(true);
    } catch (err: unknown) {
      console.error('Failed to add family member:', err);
      const error = err as { response?: { data?: { message?: string } } };
      setError(error.response?.data?.message || t('children.familyMember.addError'));
    } finally {
      setAddingFamilyMember(false);
    }
  };

  const handleRemoveFamilyMember = async (memberId: string) => {
    if (!child) return;

    try {
      setError(null);
      await childService.removeFamilyMember(child.id, memberId);
      // Reload child data
      await loadChild(child.id);
    } catch (err: unknown) {
      console.error('Failed to remove family member:', err);
      const error = err as { response?: { data?: { message?: string } } };
      setError(error.response?.data?.message || t('children.familyMember.removeError'));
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
            {isEditMode ? t('children.editChild') : t('children.addChild')}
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
          <>
            {/* Child Form */}
            <Paper sx={{ p: 3, mb: 3 }}>
              <Typography variant="h5" gutterBottom>
                {isEditMode ? t('children.editChild') : t('children.addChild')}
              </Typography>
              <Box component="form" onSubmit={handleSubmit} sx={{ mt: 3 }}>
                <TextField
                  required
                  fullWidth
                  label={t('children.form.firstName')}
                  value={firstName}
                  onChange={(e) => setFirstName(e.target.value)}
                  sx={{ mb: 2 }}
                  helperText={t('children.form.firstNameHelperText')}
                />
                <TextField
                  required
                  fullWidth
                  label={t('children.form.lastName')}
                  value={lastName}
                  onChange={(e) => setLastName(e.target.value)}
                  sx={{ mb: 2 }}
                  helperText={t('children.form.lastNameHelperText')}
                />
                <TextField
                  required
                  fullWidth
                  type="date"
                  label={t('children.form.dateOfBirth')}
                  value={dateOfBirth}
                  onChange={(e) => setDateOfBirth(e.target.value)}
                  InputLabelProps={{ shrink: true }}
                  sx={{ mb: 3 }}
                  helperText={t('children.form.dateOfBirthHelperText')}
                />
                <Button
                  type="submit"
                  variant="contained"
                  size="large"
                  startIcon={saving ? <CircularProgress size={20} /> : <SaveIcon />}
                  disabled={saving}
                >
                  {t('common.save')}
                </Button>
              </Box>
            </Paper>

            {/* Family Members (only in edit mode) */}
            {isEditMode && child && (
              <Paper sx={{ p: 3 }}>
                <Box sx={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', mb: 2 }}>
                  <Typography variant="h6">
                    {t('children.familyMembers')}
                  </Typography>
                  <Button
                    variant="outlined"
                    startIcon={<AddIcon />}
                    onClick={() => setFamilyMemberDialogOpen(true)}
                  >
                    {t('children.familyMember.add')}
                  </Button>
                </Box>
                <Divider sx={{ mb: 2 }} />
                {child.familyMembers.length === 0 ? (
                  <Typography variant="body2" color="text.secondary" sx={{ py: 2, textAlign: 'center' }}>
                    {t('common.noResults')}
                  </Typography>
                ) : (
                  <List>
                    {child.familyMembers.map((member) => (
                      <ListItem 
                        key={member.id} 
                        divider
                        sx={{ 
                          py: 2,
                          bgcolor: member.isPrimary ? 'action.hover' : 'transparent'
                        }}
                      >
                        <ListItemText
                          primary={
                            <Box sx={{ display: 'flex', alignItems: 'center', gap: 1, mb: 0.5 }}>
                              <Typography variant="subtitle1" component="span" sx={{ fontWeight: 500 }}>
                                {member.familyMember.firstName} {member.familyMember.lastName}
                              </Typography>
                              {member.isPrimary && (
                                <Chip
                                  label={t('children.familyMember.isPrimary')}
                                  color="primary"
                                  size="small"
                                />
                              )}
                            </Box>
                          }
                          secondary={
                            <Box sx={{ mt: 1 }}>
                              <Typography variant="body2" color="text.secondary" sx={{ mb: 0.5 }}>
                                📧 {member.familyMember.email}
                              </Typography>
                              {member.familyMember.phone && (
                                <Typography variant="body2" color="text.secondary" sx={{ mb: 1 }}>
                                  📱 {member.familyMember.phone}
                                </Typography>
                              )}
                              <Box sx={{ display: 'flex', gap: 1, flexWrap: 'wrap' }}>
                                <Chip
                                  label={t(`children.familyMember.relationships.${member.relationship}`)}
                                  size="small"
                                  color="primary"
                                  variant="outlined"
                                />
                                {member.canPickup ? (
                                  <Chip
                                    label={t('children.familyMember.canPickup')}
                                    size="small"
                                    color="success"
                                    variant="outlined"
                                  />
                                ) : (
                                  <Chip
                                    label={t('children.familyMember.cannotPickup')}
                                    size="small"
                                    color="default"
                                    variant="outlined"
                                  />
                                )}
                              </Box>
                            </Box>
                          }
                        />
                        <ListItemSecondaryAction>
                          {!member.isPrimary && (
                            <IconButton
                              edge="end"
                              color="error"
                              onClick={() => handleRemoveFamilyMember(member.id)}
                              aria-label="delete"
                            >
                              <DeleteIcon />
                            </IconButton>
                          )}
                        </ListItemSecondaryAction>
                      </ListItem>
                    ))}
                  </List>
                )}
              </Paper>
            )}
          </>
        )}
      </Container>

      {/* Add Family Member Dialog */}
      <Dialog
        open={familyMemberDialogOpen}
        onClose={() => !addingFamilyMember && setFamilyMemberDialogOpen(false)}
        maxWidth="sm"
        fullWidth
      >
        <DialogTitle>{t('children.familyMember.add')}</DialogTitle>
        <DialogContent>
          <Box sx={{ pt: 2 }}>
            <TextField
              required
              fullWidth
              label={t('children.familyMember.email')}
              type="email"
              value={familyMemberEmail}
              onChange={(e) => setFamilyMemberEmail(e.target.value)}
              sx={{ mb: 2 }}
              helperText={t('children.familyMember.emailHelperText')}
            />
            <FormControl fullWidth sx={{ mb: 2 }}>
              <InputLabel>{t('children.familyMember.relationship')}</InputLabel>
              <Select
                value={familyMemberRelationship}
                onChange={(e) => setFamilyMemberRelationship(e.target.value)}
                label={t('children.familyMember.relationship')}
              >
                {relationships.map((rel) => (
                  <MenuItem key={rel} value={rel}>
                    {t(`children.familyMember.relationships.${rel}`)}
                  </MenuItem>
                ))}
              </Select>
            </FormControl>
            <FormControlLabel
              control={
                <Checkbox
                  checked={familyMemberCanPickup}
                  onChange={(e) => setFamilyMemberCanPickup(e.target.checked)}
                />
              }
              label={t('children.familyMember.canPickup')}
            />
          </Box>
        </DialogContent>
        <DialogActions>
          <Button onClick={() => setFamilyMemberDialogOpen(false)} disabled={addingFamilyMember}>
            {t('common.cancel')}
          </Button>
          <Button
            onClick={handleAddFamilyMember}
            variant="contained"
            disabled={addingFamilyMember || !familyMemberEmail}
            startIcon={addingFamilyMember ? <CircularProgress size={20} /> : <AddIcon />}
          >
            {t('common.add')}
          </Button>
        </DialogActions>
      </Dialog>
    </Box>
  );
};

export default ChildForm;

