import React, { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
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
} from '@mui/material';
import {
  Add as AddIcon,
  Edit as EditIcon,
  Delete as DeleteIcon,
  ArrowBack as ArrowBackIcon,
  Logout as LogoutIcon,
  List as ListIcon,
} from '@mui/icons-material';
import { useTranslation } from 'react-i18next';
import { useAuth } from '../contexts/AuthContext';
import LanguageSwitcher from '../components/LanguageSwitcher';
import { organizationService } from '../services/organization.service';
import type { Organization } from '../services/organization.service';

const OrganizationsList: React.FC = () => {
  const { t } = useTranslation();
  const { logout } = useAuth();
  const navigate = useNavigate();
  const [organizations, setOrganizations] = useState<Organization[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [deleteDialogOpen, setDeleteDialogOpen] = useState(false);
  const [organizationToDelete, setOrganizationToDelete] = useState<Organization | null>(null);
  const [deleting, setDeleting] = useState(false);
  
  // Pagination state
  const [page, setPage] = useState(1);
  const [totalPages, setTotalPages] = useState(1);
  const [total, setTotal] = useState(0);

  useEffect(() => {
    loadOrganizations();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [page]);

  const loadOrganizations = async () => {
    try {
      setLoading(true);
      setError(null);
      const result = await organizationService.getAll({ page });
      setOrganizations(result.data);
      setTotalPages(result.pagination.totalPages);
      setTotal(result.pagination.total);
    } catch (err: unknown) {
      console.error('Failed to load organizations:', err);
      const error = err as { response?: { data?: { message?: string } } };
      setError(error.response?.data?.message || t('organizations.loadError'));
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
    navigate('/dashboard');
  };

  const handleAdd = () => {
    navigate('/admin/organizations/new');
  };

  const handleEdit = (id: string) => {
    navigate(`/admin/organizations/${id}/edit`);
  };

  const handleViewActivities = (id: string) => {
    navigate(`/admin/organizations/${id}/activities`);
  };

  const handleDeleteClick = (organization: Organization) => {
    setOrganizationToDelete(organization);
    setDeleteDialogOpen(true);
  };

  const handleDeleteConfirm = async () => {
    if (!organizationToDelete) return;

    try {
      setDeleting(true);
      await organizationService.delete(organizationToDelete.id);
      setDeleteDialogOpen(false);
      setOrganizationToDelete(null);
      // If we deleted the last item on the page and it's not page 1, go to previous page
      if (organizations.length === 1 && page > 1) {
        setPage(page - 1);
      } else {
        // Reload the current page
        await loadOrganizations();
      }
    } catch (err: unknown) {
      console.error('Failed to delete organization:', err);
      const error = err as { response?: { data?: { message?: string } } };
      setError(error.response?.data?.message || t('organizations.deleteError'));
      setDeleteDialogOpen(false);
    } finally {
      setDeleting(false);
    }
  };

  const handleDeleteCancel = () => {
    setDeleteDialogOpen(false);
    setOrganizationToDelete(null);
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
            {t('organizations.title')}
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

      <Container maxWidth="lg" sx={{ mt: 4, mb: 4 }}>
        <Box sx={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', mb: 3 }}>
          <Typography variant="h4" component="h1">
            {t('organizations.title')}
          </Typography>
          <Button
            variant="contained"
            startIcon={<AddIcon />}
            onClick={handleAdd}
            size="large"
          >
            {t('organizations.addOrganization')}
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
        ) : organizations.length === 0 ? (
          <Paper sx={{ p: 4, textAlign: 'center' }}>
            <Typography variant="h6" color="text.secondary" gutterBottom>
              {t('organizations.noOrganizations')}
            </Typography>
            <Button
              variant="contained"
              startIcon={<AddIcon />}
              onClick={handleAdd}
              sx={{ mt: 2 }}
            >
              {t('organizations.addOrganization')}
            </Button>
          </Paper>
        ) : (
          <>
            <TableContainer component={Paper}>
              <Table>
                <TableHead>
                  <TableRow>
                    <TableCell><strong>{t('organizations.name')}</strong></TableCell>
                    <TableCell><strong>{t('organizations.address')}</strong></TableCell>
                    <TableCell><strong>{t('organizations.phone')}</strong></TableCell>
                    <TableCell><strong>{t('organizations.email')}</strong></TableCell>
                    <TableCell><strong>{t('organizations.admin')}</strong></TableCell>
                    <TableCell align="right"><strong>{t('common.actions')}</strong></TableCell>
                  </TableRow>
                </TableHead>
                <TableBody>
                  {organizations.map((org) => (
                    <TableRow key={org.id} hover>
                      <TableCell>{org.name}</TableCell>
                      <TableCell>{org.address || '-'}</TableCell>
                      <TableCell>{org.phone || '-'}</TableCell>
                      <TableCell>{org.email || '-'}</TableCell>
                      <TableCell>
                        {org.admin.firstName} {org.admin.lastName}
                        <Typography variant="caption" display="block" color="text.secondary">
                          {org.admin.email}
                        </Typography>
                      </TableCell>
                      <TableCell align="right">
                        <IconButton
                          color="info"
                          onClick={() => handleViewActivities(org.id)}
                          aria-label="view activities"
                          size="small"
                          title={t('activities.viewActivities')}
                        >
                          <ListIcon />
                        </IconButton>
                        <IconButton
                          color="primary"
                          onClick={() => handleEdit(org.id)}
                          aria-label="edit"
                          size="small"
                        >
                          <EditIcon />
                        </IconButton>
                        <IconButton
                          color="error"
                          onClick={() => handleDeleteClick(org)}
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
                  {t('common.showing')} {organizations.length} {t('common.of')} {total} {t('organizations.organizations')}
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
          {t('organizations.deleteConfirmTitle')}
        </DialogTitle>
        <DialogContent>
          <DialogContentText>
            {t('organizations.deleteConfirmMessage')}
            {organizationToDelete && (
              <Box sx={{ mt: 2, p: 2, bgcolor: 'grey.100', borderRadius: 1 }}>
                <strong>{organizationToDelete.name}</strong>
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

export default OrganizationsList;

