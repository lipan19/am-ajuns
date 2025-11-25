import React from 'react';
import {
  Box,
  Button,
  IconButton,
  Typography,
  Paper,
  TextField,
  MenuItem,
  Select,
  FormControl,
  InputLabel,
  Stack,
} from '@mui/material';
import { Add as AddIcon, Delete as DeleteIcon } from '@mui/icons-material';
import { useTranslation } from 'react-i18next';
import type { PickupTime } from '../services/activity.service';

interface PickupTimesEditorProps {
  pickupTimes: PickupTime[];
  onChange: (pickupTimes: PickupTime[]) => void;
}

const DAYS_OF_WEEK = [
  { value: 1, labelKey: 'common.days.monday' },
  { value: 2, labelKey: 'common.days.tuesday' },
  { value: 3, labelKey: 'common.days.wednesday' },
  { value: 4, labelKey: 'common.days.thursday' },
  { value: 5, labelKey: 'common.days.friday' },
  { value: 6, labelKey: 'common.days.saturday' },
  { value: 7, labelKey: 'common.days.sunday' },
];

const PickupTimesEditor: React.FC<PickupTimesEditorProps> = ({ pickupTimes, onChange }) => {
  const { t } = useTranslation();

  const handleAdd = () => {
    onChange([
      ...pickupTimes,
      {
        dayOfWeek: 1,
        startTime: '15:00',
        endTime: '18:00',
      },
    ]);
  };

  const handleRemove = (index: number) => {
    onChange(pickupTimes.filter((_, i) => i !== index));
  };

  const handleChange = (index: number, field: keyof PickupTime, value: number | string) => {
    const updated = [...pickupTimes];
    updated[index] = { ...updated[index], [field]: value };
    onChange(updated);
  };

  return (
    <Box>
      <Box sx={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', mb: 2 }}>
        <Typography variant="h6">{t('activities.pickupTimes.title')}</Typography>
        <Button
          variant="outlined"
          startIcon={<AddIcon />}
          onClick={handleAdd}
          size="small"
        >
          {t('activities.pickupTimes.add')}
        </Button>
      </Box>

      {pickupTimes.length === 0 ? (
        <Paper sx={{ p: 3, textAlign: 'center', bgcolor: 'action.hover' }}>
          <Typography variant="body2" color="text.secondary">
            {t('activities.pickupTimes.empty')}
          </Typography>
        </Paper>
      ) : (
        <Stack spacing={2}>
          {pickupTimes.map((time, index) => (
            <Paper key={index} sx={{ p: 2 }}>
              <Box sx={{ display: 'flex', gap: 2, alignItems: 'flex-start' }}>
                <FormControl sx={{ minWidth: 150 }}>
                  <InputLabel>{t('activities.pickupTimes.dayOfWeek')}</InputLabel>
                  <Select
                    value={time.dayOfWeek}
                    onChange={(e) => handleChange(index, 'dayOfWeek', Number(e.target.value))}
                    label={t('activities.pickupTimes.dayOfWeek')}
                  >
                    {DAYS_OF_WEEK.map((day) => (
                      <MenuItem key={day.value} value={day.value}>
                        {t(day.labelKey)}
                      </MenuItem>
                    ))}
                  </Select>
                </FormControl>

                <TextField
                  type="time"
                  label={t('activities.pickupTimes.startTime')}
                  value={time.startTime}
                  onChange={(e) => handleChange(index, 'startTime', e.target.value)}
                  InputLabelProps={{ shrink: true }}
                  inputProps={{ step: 300 }} // 5 min intervals
                />

                <TextField
                  type="time"
                  label={t('activities.pickupTimes.endTime')}
                  value={time.endTime}
                  onChange={(e) => handleChange(index, 'endTime', e.target.value)}
                  InputLabelProps={{ shrink: true }}
                  inputProps={{ step: 300 }} // 5 min intervals
                />

                <IconButton
                  color="error"
                  onClick={() => handleRemove(index)}
                  aria-label="delete"
                >
                  <DeleteIcon />
                </IconButton>
              </Box>
            </Paper>
          ))}
        </Stack>
      )}

      <Typography variant="caption" color="text.secondary" sx={{ mt: 2, display: 'block' }}>
        {t('activities.pickupTimes.description')}
      </Typography>
    </Box>
  );
};

export default PickupTimesEditor;
