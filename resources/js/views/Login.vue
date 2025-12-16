<script setup>
import { ref } from 'vue'
import api from '../services/api'

const email = ref('')
const password = ref('')
const errorMessage = ref('') // <-- store error message

const login = async () => {
    errorMessage.value = ''
    try {
        const { data } = await api.post('/login-post', {
            email: email.value,
            password: password.value
        })

        localStorage.setItem('token', data.token)

        // Fetch profile to get userId
        const { data: profile } = await api.get('/profile', {
            headers: { Authorization: `Bearer ${data.token}` }
        })
        localStorage.setItem('userId', profile.id)

        // Redirect to dashboard
        window.location.href = '/'
    } catch (err) {
        errorMessage.value = err.response?.data?.message || 'Login failed'
    }
}

</script>

<template>
    <div class="min-h-screen flex items-center justify-center bg-gray-900">
        <div class="bg-gray-800 p-6 rounded w-96">
            <h1 class="text-white text-xl mb-4">Login</h1>

            <!-- Error message -->
            <div v-if="errorMessage" class="bg-red-600 text-white p-2 mb-2 rounded">
                {{ errorMessage }}
            </div>

            <input v-model="email" placeholder="Email" class="input" />
            <input v-model="password" type="password" placeholder="Password" class="input mt-2" />
            <button @click="login" class="btn mt-4">Login</button>
        </div>
    </div>
</template>

<style scoped>
.input { @apply w-full p-2 rounded bg-gray-700 text-white }
.btn { @apply w-full bg-blue-600 text-white p-2 rounded }
</style>
