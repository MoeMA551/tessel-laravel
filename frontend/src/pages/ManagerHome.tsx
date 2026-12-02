import { useEffect, useState } from 'react'
import {
  Alert,
  Card,
  CircularProgress,
  Stack,
  Table,
  TableBody,
  TableCell,
  TableContainer,
  TableHead,
  TableRow,
  Typography,
} from '@mui/material'
import { fetchTeam, type Team } from '../api.ts'
import { AppShell } from '../components/AppShell.tsx'

type State = { kind: 'loading' } | { kind: 'loaded'; team: Team } | { kind: 'error' }

export function ManagerHome() {
  const [state, setState] = useState<State>({ kind: 'loading' })

  useEffect(() => {
    let ignore = false
    fetchTeam()
      .then((team): State => ({ kind: 'loaded', team }))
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
      {state.kind === 'error' && <Alert severity="error">Couldn't load your team. Try again.</Alert>}
      {state.kind === 'loaded' && (
        <Stack spacing={3}>
          <div>
            <Typography variant="h4" component="h1">
              {state.team.teamName} team
            </Typography>
            <Typography color="text.secondary">
              {state.team.members.length} {state.team.members.length === 1 ? 'person' : 'people'}
            </Typography>
          </div>

          <Card variant="outlined">
            <TableContainer>
              <Table aria-label="Team members">
                <TableHead>
                  <TableRow>
                    <TableCell>Name</TableCell>
                    <TableCell>Email</TableCell>
                  </TableRow>
                </TableHead>
                <TableBody>
                  {state.team.members.map((member) => (
                    <TableRow key={member.id}>
                      <TableCell>{member.fullName}</TableCell>
                      <TableCell>{member.email}</TableCell>
                    </TableRow>
                  ))}
                </TableBody>
              </Table>
            </TableContainer>
          </Card>
        </Stack>
      )}
    </AppShell>
  )
}
