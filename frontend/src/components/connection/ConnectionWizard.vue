<template>
  <div class="fixed inset-0 bg-background/80 backdrop-blur-sm flex items-center justify-center z-50">
    <Card class="w-full max-w-2xl">
      <CardHeader>
        <CardTitle class="text-2xl">Connexion PostgreSQL</CardTitle>
        <CardDescription>
          {{ stepDescription }}
        </CardDescription>
      </CardHeader>
      <CardContent>
        <!-- Step 1: Choose Connection -->
        <div v-if="currentStep === 'connection'" class="space-y-4">
          <div class="space-y-2">
            <Label>Connexions sauvegardées</Label>
            <Select v-model="selectedConnectionName" @update:modelValue="onConnectionSelected">
              <SelectTrigger>
                <SelectValue placeholder="Choisir une connexion..." />
              </SelectTrigger>
              <SelectContent>
                <SelectItem v-for="(conn, name) in connectionStore.connections" :key="name" :value="name">
                  {{ name }} ({{ conn.host }}:{{ conn.port }})
                </SelectItem>
              </SelectContent>
            </Select>
          </div>

          <Separator class="my-4" />

          <div class="space-y-4">
            <Label class="text-base font-semibold">Ou créer une nouvelle connexion</Label>

            <div class="space-y-2">
              <Label for="new-conn-name">Nom de la connexion</Label>
              <Input
                id="new-conn-name"
                v-model="newConnection.name"
                placeholder="Local, Production, etc."
              />
            </div>

            <div class="grid grid-cols-2 gap-4">
              <div class="space-y-2">
                <Label for="host">Host</Label>
                <Input
                  id="host"
                  v-model="newConnection.host"
                  placeholder="localhost"
                />
              </div>

              <div class="space-y-2">
                <Label for="port">Port</Label>
                <Input
                  id="port"
                  v-model.number="newConnection.port"
                  type="number"
                  placeholder="5432"
                />
              </div>
            </div>

            <Button @click="handleSaveConnection" :disabled="!canSaveConnection" class="w-full">
              Sauvegarder la connexion
            </Button>
          </div>
        </div>

        <!-- Step 2: Choose User -->
        <div v-else-if="currentStep === 'user'" class="space-y-4">
          <div class="space-y-2">
            <Label>Utilisateurs disponibles</Label>
            <Select v-model="selectedUsername" @update:modelValue="onUserSelected">
              <SelectTrigger>
                <SelectValue placeholder="Choisir un utilisateur..." />
              </SelectTrigger>
              <SelectContent>
                <SelectItem v-for="user in availableUsers" :key="user" :value="user">
                  {{ user }}
                </SelectItem>
              </SelectContent>
            </Select>
          </div>

          <Separator class="my-4" />

          <div class="space-y-4">
            <Label class="text-base font-semibold">Ou ajouter un nouvel utilisateur</Label>

            <div class="space-y-2">
              <Label for="username">Username</Label>
              <Input
                id="username"
                v-model="newUser.username"
                placeholder="postgres"
              />
            </div>

            <div class="space-y-2">
              <Label for="password">Password</Label>
              <Input
                id="password"
                v-model="newUser.password"
                type="password"
                placeholder="••••••••"
              />
            </div>

            <div class="flex gap-2">
              <Button
                variant="outline"
                @click="handleTestUser"
                :disabled="!canTestUser || isTesting"
                class="flex-1"
              >
                {{ isTesting ? 'Test...' : 'Tester' }}
              </Button>
              <Button
                @click="handleSaveUser"
                :disabled="!canTestUser"
                class="flex-1"
              >
                Sauvegarder l'utilisateur
              </Button>
            </div>
          </div>

          <div v-if="userPassword" class="mt-4 p-3 bg-muted rounded-md">
            <p class="text-sm text-muted-foreground">
              Mot de passe saisi pour {{ selectedUsername }}
            </p>
          </div>
        </div>

        <!-- Step 3: Choose Database -->
        <div v-else-if="currentStep === 'database'" class="space-y-4">
          <div v-if="isLoadingDatabases" class="text-center py-8">
            <p>Chargement des bases de données...</p>
          </div>

          <div v-else class="space-y-2">
            <Label>Base de données</Label>
            <Select v-model="selectedDatabase">
              <SelectTrigger>
                <SelectValue placeholder="Choisir une base de données..." />
              </SelectTrigger>
              <SelectContent>
                <SelectItem v-for="db in availableDatabases" :key="db" :value="db">
                  {{ db }}
                </SelectItem>
              </SelectContent>
            </Select>
          </div>
        </div>

        <div v-if="connectionStore.error" class="mt-4 text-sm text-destructive">
          {{ connectionStore.error }}
        </div>
      </CardContent>

      <CardFooter class="flex justify-between">
        <Button
          v-if="currentStep !== 'connection'"
          variant="outline"
          @click="previousStep"
        >
          Retour
        </Button>
        <div v-else></div>

        <Button
          @click="nextStep"
          :disabled="!canProceed || connectionStore.isConnecting"
        >
          {{ currentStep === 'database' ? (connectionStore.isConnecting ? 'Connexion...' : 'Se connecter') : 'Suivant' }}
        </Button>
      </CardFooter>
    </Card>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { useConnectionStore } from '@/stores/connection'
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Button } from '@/components/ui/button'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { Separator } from '@/components/ui/separator'

const emit = defineEmits<{
  connected: []
}>()

const connectionStore = useConnectionStore()

type Step = 'connection' | 'user' | 'database'

const currentStep = ref<Step>('connection')
const selectedConnectionName = ref<string>('')
const selectedUsername = ref<string>('')
const selectedDatabase = ref<string>('')

const newConnection = ref({
  name: '',
  host: 'localhost',
  port: 5432
})

const newUser = ref({
  username: '',
  password: ''
})

const userPassword = ref<string>('')

const availableUsers = ref<string[]>([])
const availableDatabases = ref<string[]>([])
const isLoadingDatabases = ref(false)
const isTesting = ref(false)

const stepDescription = computed(() => {
  switch (currentStep.value) {
    case 'connection':
      return 'Étape 1/3 : Choisissez ou créez une connexion'
    case 'user':
      return 'Étape 2/3 : Choisissez ou ajoutez un utilisateur'
    case 'database':
      return 'Étape 3/3 : Sélectionnez une base de données'
    default:
      return ''
  }
})

const canSaveConnection = computed(() => {
  return newConnection.value.name && newConnection.value.host && newConnection.value.port
})

const canTestUser = computed(() => {
  return newUser.value.username && newUser.value.password
})

const canProceed = computed(() => {
  switch (currentStep.value) {
    case 'connection':
      return !!selectedConnectionName.value
    case 'user':
      // Can proceed if username is selected (password already saved for existing users)
      return !!selectedUsername.value
    case 'database':
      return !!selectedDatabase.value
    default:
      return false
  }
})

onMounted(async () => {
  await connectionStore.loadConnections()
})

async function onConnectionSelected(connectionName: string) {
  selectedConnectionName.value = connectionName
  availableUsers.value = await connectionStore.getUsersForConnection(connectionName)
}

function onUserSelected(username: string) {
  selectedUsername.value = username
  // Clear password when switching users
  userPassword.value = ''
}

async function handleSaveConnection() {
  const success = await connectionStore.saveConnection(
    newConnection.value.name,
    newConnection.value.host,
    newConnection.value.port
  )

  if (success) {
    selectedConnectionName.value = newConnection.value.name
    await onConnectionSelected(newConnection.value.name)
    newConnection.value = { name: '', host: 'localhost', port: 5432 }
  }
}

async function handleTestUser() {
  if (!selectedConnectionName.value) return

  isTesting.value = true
  const success = await connectionStore.testConnection(
    connectionStore.connections[selectedConnectionName.value].host,
    connectionStore.connections[selectedConnectionName.value].port,
    newUser.value.username,
    newUser.value.password
  )
  isTesting.value = false

  if (success) {
    alert('Connexion réussie !')
  }
}

async function handleSaveUser() {
  if (!selectedConnectionName.value) return

  const success = await connectionStore.saveUser(
    selectedConnectionName.value,
    newUser.value.username,
    newUser.value.password
  )

  if (success) {
    selectedUsername.value = newUser.value.username
    userPassword.value = newUser.value.password
    await onConnectionSelected(selectedConnectionName.value)
    newUser.value = { username: '', password: '' }
  }
}

async function nextStep() {
  if (currentStep.value === 'connection') {
    currentStep.value = 'user'
  } else if (currentStep.value === 'user') {
    // If user just selected existing user, need to ask for password
    if (!userPassword.value && selectedUsername.value) {
      // For now, just move to database step - password should already be saved
      // In production, you might want to ask for password confirmation
    }

    isLoadingDatabases.value = true
    currentStep.value = 'database'

    try {
      availableDatabases.value = await connectionStore.listDatabases(
        selectedConnectionName.value,
        selectedUsername.value
      )
    } finally {
      isLoadingDatabases.value = false
    }
  } else if (currentStep.value === 'database') {
    const success = await connectionStore.activateConnection(
      selectedConnectionName.value,
      selectedUsername.value,
      selectedDatabase.value
    )

    if (success) {
      emit('connected')
    }
  }
}

function previousStep() {
  if (currentStep.value === 'database') {
    currentStep.value = 'user'
  } else if (currentStep.value === 'user') {
    currentStep.value = 'connection'
  }
}
</script>
