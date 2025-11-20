import React, { useEffect, useState } from 'react';
import { useNavigate, useParams } from 'react-router-dom';
import {
  Container,
  Box,
  Typography,
  Paper,
  Button,
  Table,
  TableBody,
  TableCell,
  TableContainer,
  TableHead,
  TableRow,
  IconButton,
  AppBar,
  Toolbar,
  CircularProgress,
  Alert,
  Dialog,
  DialogTitle,
  DialogContent,
  DialogContentText,
  DialogActions,
  Pagination,
  Chip,
} from '@mui/material';
import {
  Add as AddIcon,
  Edit as EditIcon,
  Delete as DeleteIcon,
  ArrowBack as ArrowBackIcon,
  Logout as LogoutIcon,
} from '@mui/icons-material';
import { useTranslation } from 'react-i18next';
import { useAuth } from '../contexts/AuthContext';
import LanguageSwitcher from '../components/LanguageSwitcher';
import { activityService } from '../services/activity.service';
import { organizationService } from '../services/organization.service';
import type { Activity } from '../services/activity.service';

const ActivitiesList: React.FC = () => {
  const { t } = useTranslation();
  const { logout } = useAuth();
  const navigate = useNavigate();
  const { organizationId } = useParams<{ organizationId: string }>();
  
  const [activities, setActivities] = useState<Activity[]>([]);
  const [organizationName, setOrganizationName] = useState<string>('');
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [deleteDialogOpen, setDeleteDialogOpen] = useState(false);
  const [activityToDelete, setActivityToDelete] = useState<Activity | null>(null);
  const [deleting, setDeleting] = useState(false);
  
  // Pagination state
  const [page, setPage] = useState(1);
  const [totalPages, setTotalPages] = useState(1);
  const [total, setTotal] = useState(0);

  useEffect(() => {
    if (organizationId) {
      loadOrganization();
      loadActivities();
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [organizationId, page]);

  const loadOrganization = async () => {
    try {
      const org = await organizationService.getById(organizationId!);
      setOrganizationName(org.name);
    } catch (err: unknown) {
      console.error('Failed to load organization:', err);
    }
  };

  const loadActivities = async () => {
    try {
      setLoading(true);
      setError(null);
      const result = await activityService.getAllByOrganization(organizationId!, { page });
      setActivities(result.data);
      setTotalPages(result.pagination.totalPages);
      setTotal(result.pagination.total);
    } catch (err: unknown) {
      console.error('Failed to load activities:', err);
      const error = err as { response?: { data?: { message?: string } } };
      setError(error.response?.data?.message || t('activities.loadError'));
    } finally {
      setLoading(false);
    }
  };

  const handlePageChange = (_event: React.ChangeEvent<unknown>, value: number) => {
    setPage(value);
  };

  const handleLogout = async () => {
    await logout();
    navigate('/login');
  };

  const handleBack = () => {
    navigate('/admin/organizations');
  };

  const handleAdd = () => {
    navigate(`/admin/organizations/${organizationId}/activities/new`);
  };

  const handleEdit = (id: string) => {
    navigate(`/admin/organizations/${organizationId}/activities/${id}/edit`);
  };

  const handleDeleteClick = (activity: Activity) => {
    setActivityToDelete(activity);
    setDeleteDialogOpen(true);
  };

  const handleDeleteConfirm = async () => {
    if (!activityToDelete || !organizationId) return;

    try {
      setDeleting(true);
      await activityService.delete(organizationId, activityToDelete.id);
      setDeleteDialogOpen(false);
      setActivityToDelete(null);
      // If we deleted the last item on the page and it's not page 1, go to previous page
      if (activities.length === 1 && page > 1) {
        setPage(page - 1);
      } else {
        await loadActivities();
      }
    } catch (err: unknown) {
      console.error('Failed to delete activity:', err);
      const error = err as { response?: { data?: { message?: string } } };
      setError(error.response?.data?.message || t('activities.deleteError'));
      setDeleteDialogOpen(false);
    } finally {
      setDeleting(false);
    }
  };

  const handleDeleteCancel = () => {
    setDeleteDialogOpen(false);
    setActivityToDelete(null);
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
              {t('activities.title')}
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

      <Container maxWidth="lg" sx={{ mt: 4, mb: 4 }}>
        <Box sx={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', mb: 3 }}>
          <Typography variant="h4" component="h1">
            {t('activities.title')}
          </Typography>
          <Button
            variant="contained"
            startIcon={<AddIcon />}
            onClick={handleAdd}
            size="large"
          >
            {t('activities.addActivity')}
          </Button>
        </Box>

        {error && (
          <Alert severity="error" sx={{ mb: 3 }} onClose={() => setError(null)}>
            {error}
          </Alert>
        )}

        {loading ? (
          <Box sx={{ display: 'flex', justifyContent: 'center', py: 8 }}>
            <CircularProgress />
          </Box>
        ) : activities.length === 0 ? (
          <Paper sx={{ p: 4, textAlign: 'center' }}>
            <Typography variant="h6" color="text.secondary" gutterBottom>
              {t('activities.noActivities')}
            </Typography>
            <Button
              variant="contained"
              startIcon={<AddIcon />}
              onClick={handleAdd}
              sx={{ mt: 2 }}
            >
              {t('activities.addActivity')}
            </Button>
          </Paper>
        ) : (
          <>
            <TableContainer component={Paper}>
              <Table>
                <TableHead>
                  <TableRow>
                    <TableCell><strong>{t('activities.name')}</strong></TableCell>
                    <TableCell><strong>{t('activities.description')}</strong></TableCell>
                    <TableCell><strong>{t('activities.location')}</strong></TableCell>
                    <TableCell><strong>{t('activities.staff')}</strong></TableCell>
                    <TableCell><strong>{t('activities.status')}</strong></TableCell>
                    <TableCell align="right"><strong>{t('common.edit')}</strong></TableCell>
                  </TableRow>
                </TableHead>
                <TableBody>
                  {activities.map((activity) => (
                    <TableRow key={activity.id} hover>
                      <TableCell>{activity.name}</TableCell>
                      <TableCell>
                        {activity.description ? (
                          <Typography variant="body2" sx={{ 
                            maxWidth: '300px', 
                            overflow: 'hidden', 
                            textOverflow: 'ellipsis',
                            whiteSpace: 'nowrap',
                          }}>
                            {activity.description}
                          </Typography>
                        ) : (
                          '-'
                        )}
                      </TableCell>
                      <TableCell>{activity.location || '-'}</TableCell>
                      <TableCell>
                        {activity.staffAssignments && activity.staffAssignments.length > 0 ? (
                          <Box sx={{ display: 'flex', flexWrap: 'wrap', gap: 0.5 }}>
                            {activity.staffAssignments.map((assignment) => (
                              <Chip
                                key={assignment.id}
                                label={`${assignment.staff.firstName} ${assignment.staff.lastName}`}
                                size="small"
                                variant="outlined"
                                sx={{ fontSize: '0.75rem' }}
                              />
                            ))}
                          </Box>
                        ) : (
                          <Typography variant="body2" color="text.secondary">
                            {t('activities.noStaff')}
                          </Typography>
                        )}
                      </TableCell>
                      <TableCell>
                        <Chip 
                          label={activity.isActive ? t('activities.active') : t('activities.inactive')}
                          color={activity.isActive ? 'success' : 'default'}
                          size="small"
                        />
                      </TableCell>
                      <TableCell align="right">
                        <IconButton
                          color="primary"
                          onClick={() => handleEdit(activity.id)}
                          aria-label="edit"
                          size="small"
                        >
                          <EditIcon />
                        </IconButton>
                        <IconButton
                          color="error"
                          onClick={() => handleDeleteClick(activity)}
                          aria-label="delete"
                          size="small"
                        >
                          <DeleteIcon />
                        </IconButton>
                      </TableCell>
                    </TableRow>
                  ))}
                </TableBody>
              </Table>
            </TableContainer>
            
            {/* Pagination */}
            {totalPages > 1 && (
              <Box sx={{ display: 'flex', justifyContent: 'center', alignItems: 'center', mt: 3, gap: 2 }}>
                <Typography variant="body2" color="text.secondary">
                  {t('common.showing')} {activities.length} {t('common.of')} {total} {t('activities.activities')}
                </Typography>
                <Pagination
                  count={totalPages}
                  page={page}
                  onChange={handlePageChange}
                  color="primary"
                  size="large"
                  showFirstButton
                  showLastButton
                />
              </Box>
            )}
          </>
        )}
      </Container>

      {/* Delete Confirmation Dialog */}
      <Dialog
        open={deleteDialogOpen}
        onClose={handleDeleteCancel}
        aria-labelledby="delete-dialog-title"
      >
        <DialogTitle id="delete-dialog-title">
          {t('activities.deleteConfirmTitle')}
        </DialogTitle>
        <DialogContent>
          <DialogContentText>
            {t('activities.deleteConfirmMessage')}
            {activityToDelete && (
              <Box sx={{ mt: 2, p: 2, bgcolor: 'grey.100', borderRadius: 1 }}>
                <strong>{activityToDelete.name}</strong>
              </Box>
            )}
          </DialogContentText>
        </DialogContent>
        <DialogActions>
          <Button onClick={handleDeleteCancel} disabled={deleting}>
            {t('common.cancel')}
          </Button>
          <Button
            onClick={handleDeleteConfirm}
            color="error"
            variant="contained"
            disabled={deleting}
            startIcon={deleting ? <CircularProgress size={20} /> : <DeleteIcon />}
          >
            {t('common.delete')}
          </Button>
        </DialogActions>
      </Dialog>
    </Box>
  );
};

export default ActivitiesList;

