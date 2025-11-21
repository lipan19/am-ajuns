import { BrowserRouter as Router, Routes, Route, Navigate } from 'react-router-dom';
import { ThemeProvider } from '@mui/material/styles';
import CssBaseline from '@mui/material/CssBaseline';
import { AuthProvider } from './contexts/AuthContext';
import ProtectedRoute from './components/ProtectedRoute';
import NotificationPermissionBanner from './components/NotificationPermissionBanner';
import Login from './pages/Login';
import Register from './pages/Register';
import ForgotPassword from './pages/ForgotPassword';
import ResetPassword from './pages/ResetPassword';
import Dashboard from './pages/Dashboard';
import Unauthorized from './pages/Unauthorized';
import Account from './pages/Account';
import OrganizationsList from './pages/OrganizationsList';
import OrganizationForm from './pages/OrganizationForm';
import ActivitiesList from './pages/ActivitiesList';
import ActivityForm from './pages/ActivityForm';
import MyChildren from './pages/MyChildren';
import ChildForm from './pages/ChildForm';
import ActivityView from './pages/ActivityView';
import MyActivities from './pages/MyActivities';
import TodayActivities from './pages/TodayActivities';
import theme from './theme';
import './i18n/config';

function App() {
  return (
    <ThemeProvider theme={theme}>
      <CssBaseline />
      <AuthProvider>
        <Router>
          <NotificationPermissionBanner />
          <Routes>
            <Route path="/login" element={<Login />} />
            <Route path="/register" element={<Register />} />
            <Route path="/forgot-password" element={<ForgotPassword />} />
            <Route path="/reset-password" element={<ResetPassword />} />
            <Route path="/unauthorized" element={<Unauthorized />} />
            <Route
              path="/dashboard"
              element={
                <ProtectedRoute>
                  <Dashboard />
                </ProtectedRoute>
              }
            />
            <Route
              path="/account"
              element={
                <ProtectedRoute>
                  <Account />
                </ProtectedRoute>
              }
            />
            <Route
              path="/admin/organizations"
              element={
                <ProtectedRoute requireAdmin>
                  <OrganizationsList />
                </ProtectedRoute>
              }
            />
            <Route
              path="/admin/organizations/:id/edit"
              element={
                <ProtectedRoute requireAdmin>
                  <OrganizationForm />
                </ProtectedRoute>
              }
            />
            <Route
              path="/admin/organizations/new"
              element={
                <ProtectedRoute requireAdmin>
                  <OrganizationForm />
                </ProtectedRoute>
              }
            />
            <Route
              path="/admin/organizations/:organizationId/activities"
              element={
                <ProtectedRoute roles={['ROLE_ADMIN', 'ROLE_ORGANIZATION_ADMIN']}>
                  <ActivitiesList />
                </ProtectedRoute>
              }
            />
            <Route
              path="/admin/organizations/:organizationId/activities/new"
              element={
                <ProtectedRoute roles={['ROLE_ADMIN', 'ROLE_ORGANIZATION_ADMIN']}>
                  <ActivityForm />
                </ProtectedRoute>
              }
            />
            <Route
              path="/admin/organizations/:organizationId/activities/:id/edit"
              element={
                <ProtectedRoute roles={['ROLE_ADMIN', 'ROLE_ORGANIZATION_ADMIN']}>
                  <ActivityForm />
                </ProtectedRoute>
              }
            />
            <Route
              path="/parent/children"
              element={
                <ProtectedRoute roles={['ROLE_PARENT']}>
                  <MyChildren />
                </ProtectedRoute>
              }
            />
            <Route
              path="/parent/children/new"
              element={
                <ProtectedRoute roles={['ROLE_PARENT']}>
                  <ChildForm />
                </ProtectedRoute>
              }
            />
            <Route
              path="/parent/children/:id/edit"
              element={
                <ProtectedRoute roles={['ROLE_PARENT']}>
                  <ChildForm />
                </ProtectedRoute>
              }
            />
            <Route
              path="/activities/:id/view"
              element={
                <ProtectedRoute>
                  <ActivityView />
                </ProtectedRoute>
              }
            />
            <Route
              path="/staff/activities"
              element={
                <ProtectedRoute roles={['ROLE_STAFF']}>
                  <MyActivities />
                </ProtectedRoute>
              }
            />
            <Route
              path="/parent/today-activities"
              element={
                <ProtectedRoute roles={['ROLE_PARENT']}>
                  <TodayActivities />
                </ProtectedRoute>
              }
            />
            <Route path="/" element={<Navigate to="/dashboard" replace />} />
            <Route path="*" element={<Navigate to="/dashboard" replace />} />
          </Routes>
        </Router>
      </AuthProvider>
    </ThemeProvider>
  );
}

export default App;
