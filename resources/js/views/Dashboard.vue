<script setup>
import { ref, onMounted, watch } from 'vue'
import api from '../services/api'
import { echo } from '../services/echo'
import OrderForm from '../components/OrderForm.vue'

// Reactive states
const profile = ref({ id: null, balance: 0, assets: [] })

const isSubscribed = ref(false)
const isLoading = ref(true)
const error = ref(null)

const buyOrders = ref([])
const sellOrders = ref([])

// Fetch user profile
const fetchProfile = async () => {
    try {
        const token = localStorage.getItem('token')
        const { data } = await api.get('/profile', {
            headers: { Authorization: `Bearer ${token}` }
        })
        console.log('Profile fetched:', data)
        profile.value = data
        
        if (data.id) {
            localStorage.setItem('userId', data.id)
        }
        
        return data
    } catch (err) {
        console.error('Failed to fetch profile', err)
        window.location.href = '/login'
    }
}

// Fetch orders (example: BTC)
const fetchOrders = async () => {
    try {
        const token = localStorage.getItem('token')
        console.log('Fetching orders...')
        
        const { data } = await api.get('/orders?symbol=BTC', {
            headers: { Authorization: `Bearer ${token}` }
        })
        
        console.log('Orders data:', data)
        
        // Store separately
        buyOrders.value = data.buy || []
        sellOrders.value = data.sell || []
        
        console.log('Buy orders:', buyOrders.value.length)
        console.log('Sell orders:', sellOrders.value.length)
        
        isLoading.value = false
    } catch (err) {
        console.error('Failed to fetch orders', err)
        error.value = 'Failed to load orders'
        isLoading.value = false
    }
}

// Subscribe to real-time updates
const subscribeToUpdates = (userId) => {
    if (!userId) {
        console.error('Cannot subscribe: User ID not found')
        return
    }
    
    if (isSubscribed.value) {
        console.log('Already subscribed')
        return
    }
    
    console.log('Subscribing to channel: private-user.' + userId)
    
    echo.private(`private-user.${userId}`)
        .listen('OrderMatched', (e) => {
            console.log('OrderMatched event received:', e)
            fetchProfile()
            fetchOrders()
        })
        .error((error) => {
            console.error('Subscription error:', error)
        })
    
    isSubscribed.value = true
}

// Watch for profile changes and subscribe when ID is available
watch(() => profile.value.id, (newId) => {
    if (newId && !isSubscribed.value) {
        console.log('User ID available, subscribing...', newId)
        subscribeToUpdates(newId)
    }
})

// Logout function
const logout = () => {
    if (profile.value.id) {
        echo.leave(`private-user.${profile.value.id}`)
    }
    
    localStorage.removeItem('token')
    localStorage.removeItem('userId')
    window.location.href = '/login'
}

// Initialize on mount
onMounted(async () => {
    const profileData = await fetchProfile()
    await fetchOrders()
    
    if (profileData?.id) {
        subscribeToUpdates(profileData.id)
    }
})
</script>

<template>
<div class="p-6 min-h-screen bg-gray-900 text-white">

    <!-- Logout button -->
    <div class="flex justify-end mb-6 gap-2">

        <span class="text-green-400">Hello</span> 
        <span class="text-white">{{ profile.name }}</span> 

        <button @click="logout" class="bg-red-600 px-4 py-2 rounded hover:bg-red-700">
            Logout
        </button>
    </div>

    <div class="grid grid-cols-2 gap-4">



        <!-- User Wallet -->
        <div class="bg-gray-800 p-4 rounded">
            <h2 class="text-white mb-2">Wallet</h2>
            <p class="text-green-400">USD: {{ profile.balance }}</p>
            <div v-for="a in profile.assets" :key="a.symbol" class="text-white">
                {{ a.symbol }}: {{ a.amount }}
            </div>
        </div>
        <!-- User Wallet -->





        <!-- Order Form -->
        <OrderForm @submitted="fetchOrders(); fetchProfile();" />
        <!-- Order Form -->




        <!-- Buy Orders Table -->
        <div class="bg-gray-800 p-4 rounded">
            <h2 class="text-green-400 mb-2">Buy Orders</h2>
            <div v-if="buyOrders.length === 0" class="text-gray-400">
                No buy orders
            </div>
            <table v-else class="w-full text-white">
                <thead>
                    <tr class="border-b border-gray-600">
                        <th class="text-left px-2">Price</th>
                        <th class="text-left px-2">Amount</th>
                        <th class="text-left px-2">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="o in buyOrders" :key="o.id" class="border-b border-gray-700">
                        <td class="px-2 text-green-400">{{ parseFloat(o.price).toFixed(2) }}</td>
                        <td class="px-2">{{ parseFloat(o.amount).toFixed(2) }}</td>
                        <td class="px-2">{{ (parseFloat(o.price) * parseFloat(o.amount)).toFixed(2) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <!-- Buy Orders Table -->




        <!-- Sell Orders Table -->
        <div class="bg-gray-800 p-4 rounded">
            <h2 class="text-red-400 mb-2">Sell Orders</h2>
            <div v-if="sellOrders.length === 0" class="text-gray-400">
                No sell orders
            </div>
            <table v-else class="w-full text-white">
                <thead>
                    <tr class="border-b border-gray-600">
                        <th class="text-left px-2">Price</th>
                        <th class="text-left px-2">Amount</th>
                        <th class="text-left px-2">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="o in sellOrders" :key="o.id" class="border-b border-gray-700">
                        <td class="px-2 text-red-400">{{ parseFloat(o.price).toFixed(2) }}</td>
                        <td class="px-2">{{ parseFloat(o.amount).toFixed(2) }}</td>
                        <td class="px-2">{{ (parseFloat(o.price) * parseFloat(o.amount)).toFixed(2) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <!-- Sell Orders Table -->

    </div>
</div>
</template>

<style scoped>
/* Optional: Tailwind custom classes if needed */
</style>