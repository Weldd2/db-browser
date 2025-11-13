<template>
  <div class="fixed inset-0 bg-background/80 backdrop-blur-sm flex items-center justify-center z-50">
    <Card class="w-full max-w-md">
      <CardHeader>
        <CardTitle class="text-2xl">Connexion PostgreSQL</CardTitle>
        <CardDescription>
          Connectez-vous à votre base de données PostgreSQL
        </CardDescription>
      </CardHeader>
      <CardContent>
        <form @submit.prevent="handleConnect" class="space-y-4">
          <div class="space-y-2">
            <Label for="host">Host</Label>
            <Input
              id="host"
              v-model="form.host"
              type="text"
              required
              placeholder="localhost"
            />
          </div>

          <div class="space-y-2">
            <Label for="port">Port</Label>
            <Input
              id="port"
              v-model.number="form.port"
              type="number"
              required
              placeholder="5432"
            />
          </div>

          <div class="space-y-2">
            <Label for="database">Database</Label>
            <Input
              id="database"
              v-model="form.database"
              type="text"
              required
              placeholder="postgres"
            />
          </div>

          <div class="space-y-2">
            <Label for="username">Username</Label>
            <Input
              id="username"
              v-model="form.username"
              type="text"
              required
              placeholder="postgres"
            />
          </div>

          <div class="space-y-2">
            <Label for="password">Password</Label>
            <Input
              id="password"
              v-model="form.password"
              type="password"
              required
              placeholder="••••••••"
            />
          </div>

          <div v-if="connectionStore.error" class="text-sm text-destructive">
            {{ connectionStore.error }}
          </div>

          <div class="flex gap-3 pt-4">
            <Button
              type="button"
              variant="outline"
              @click="handleTest"
              :disabled="connectionStore.isConnecting"
              class="flex-1"
            >
              Tester
            </Button>
            <Button
              type="submit"
              :disabled="connectionStore.isConnecting"
              class="flex-1"
            >
              {{ connectionStore.isConnecting ? 'Connexion...' : 'Se connecter' }}
            </Button>
          </div>
        </form>
      </CardContent>
    </Card>
  </div>
</template>

<script setup lang="ts">
import { reactive, onMounted } from 'vue'
import { useConnectionStore } from '@/stores/connection'
import type { DatabaseConnection } from '@/types'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Button } from '@/components/ui/button'

const emit = defineEmits<{
  connected: []
}>()

const connectionStore = useConnectionStore()

const form = reactive<DatabaseConnection>({
  host: 'localhost',
  port: 5432,
  database: 'postgres',
  username: 'postgres',
  password: ''
})

onMounted(() => {
  const stored = connectionStore.loadStoredConnection()
  if (stored) {
    form.host = stored.host
    form.port = stored.port
    form.database = stored.database
    form.username = stored.username
  }
})

async function handleTest() {
  const success = await connectionStore.testConnection(form)
  if (success) {
    alert('Connexion réussie !')
  }
}

async function handleConnect() {
  const success = await connectionStore.connect(form)
  if (success) {
    emit('connected')
  }
}
</script>
