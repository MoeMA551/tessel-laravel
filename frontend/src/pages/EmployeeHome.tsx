import { useEffect, useState } from 'react'
import { Alert, Card, CardContent, Chip, CircularProgress, Stack, Typography } from '@mui/material'
import { fetchEmployeeHome, type EmployeeHome as EmployeeHomeData } from '../api.ts'
import { AppShell } from '../components/AppShell.tsx'

type State = { kind: 'loading' } | { kind: 'loaded'; data: EmployeeHomeData } | { kind: 'error' }

const COMING_NEXT = ['Ask for time off', 'Clock in and out', 'Explain a late or missed clock-in']

export function EmployeeHome() {
  const [state, setState] = useState<State>({ kind: 'loading' })

  useEffect(() => {
    let ignore = false
    fetchEmployeeHome()
      .then((data): State => ({ kind: 'loaded', data }))
      .catch((): State => ({ kind: 'error' }))
      .then((next) => {
        if (!ignore) setState(next)
      })
    return () => {
      ignore = true
    }
  }, [])

  return (
    <AppShell>
      {state.kind === 'loading' && <CircularProgress aria-label="Loading" />}
      {state.kind === 'error' && <Alert severity="error">Couldn't load your home page. Try again.</Alert>}
      {state.kind === 'loaded' && (
        <Stack spacing={3}>
          <Typography variant="h4" component="h1">
            Hi, {state.data.fullName.split(' ')[0]}
          </Typography>

          <Card variant="outlined">
            <CardContent>
              <Typography variant="overline" color="text.secondary">
                Your team
              </Typography>
              <Typography variant="h6">{state.data.teamName}</Typography>
              {state.data.managerName && (
                <Typography color="text.secondary">Manager: {state.data.managerName}</Typography>
              )}
            </CardContent>
          </Card>

          <Card variant="outlined">
            <CardContent>
              <Typography variant="overline" color="text.secondary">
                Coming next
              </Typography>
              <Stack spacing={1} sx={{ mt: 1 }}>
                {COMING_NEXT.map((item) => (
                  <Stack key={item} direction="row" spacing={1} sx={{ alignItems: 'center' }}>
                    <Typography>{item}</Typography>
                    <Chip size="small" label="Soon" />
                  </Stack>
                ))}
              </Stack>
            </CardContent>
          </Card>
        </Stack>
      )}
    </AppShell>
  )
}
