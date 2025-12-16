<script setup>
import { ref } from 'vue'
import api from '../services/api'

const emit = defineEmits(['submitted'])

// Define initial form values
const initialForm = {
    symbol: 'BTC',
    side: 'buy',
    price: '',
    amount: ''
}

const form = ref({ ...initialForm })
const isLoading = ref(false)
const error = ref(null)

const submit = async () => {
    // Fixed validation - handle both string and number
    const price = form.value.price
    const amount = form.value.amount
    
    if (price === '' || amount === '') {
        error.value = 'Please fill in all fields'
        return
    }
    
    // Convert to numbers for validation
    const priceNum = parseFloat(price)
    const amountNum = parseFloat(amount)
    
    if (isNaN(priceNum) || isNaN(amountNum)) {
        error.value = 'Please enter valid numbers'
        return
    }
    
    if (priceNum <= 0 || amountNum <= 0) {
        error.value = 'Price and amount must be positive'
        return
    }
    
    isLoading.value = true
    error.value = null
    
    try {
        // Ensure we send numbers to API
        await api.post('/orders', {
            symbol: form.value.symbol,
            side: form.value.side,
            price: priceNum,
            amount: amountNum
        })
        emit('submitted')
        
        // Reset to initial values
        form.value = { ...initialForm }
        
        // Optional: Show success message
        console.log('Order placed successfully!')
    } catch (err) {
        error.value = err.response?.data?.message || 'Failed to place order'
        console.error('Order submission failed:', err)
    } finally {
        isLoading.value = false
    }
}

// Clear error when user starts typing
const clearError = () => {
    error.value = null
}
</script>

<template>
    <div class="bg-gray-800 p-4 rounded">
        <h2 class="text-white mb-4 font-semibold">Place Order</h2>
        
        <!-- Error message -->
        <div v-if="error" class="mb-3 p-2 bg-red-900/50 text-red-200 rounded text-sm">
            {{ error }}
        </div>
        
        <!-- Symbol select -->
        <div class="mb-3">
            <label class="block text-gray-400 text-sm mb-1">Symbol</label>
            <select 
                v-model="form.symbol" 
                class="input"
                :disabled="isLoading"
            >
                <option>BTC</option>
                <option>ETH</option>
            </select>
        </div>
        
        <!-- Side select -->
        <div class="mb-3">
            <label class="block text-gray-400 text-sm mb-1">Side</label>
            <select 
                v-model="form.side" 
                class="input"
                :disabled="isLoading"
            >
                <option value="buy">Buy</option>
                <option value="sell">Sell</option>
            </select>
        </div>
        
        <!-- Price input -->
        <div class="mb-3">
            <label class="block text-gray-400 text-sm mb-1">Price</label>
            <input 
                v-model="form.price" 
                @input="clearError"
                placeholder="0.00" 
                type="number"
                step="0.01"
                min="0"
                :disabled="isLoading"
                class="input" 
            />
        </div>
        
        <!-- Amount input -->
        <div class="mb-4">
            <label class="block text-gray-400 text-sm mb-1">Amount</label>
            <input 
                v-model="form.amount" 
                @input="clearError"
                placeholder="0.00" 
                type="number"
                step="0.001"
                min="0"
                :disabled="isLoading"
                class="input" 
            />
        </div>
        
        <!-- Submit button -->
        <button 
            @click="submit" 
            :disabled="isLoading || form.price === '' || form.amount === ''"
            class="btn w-full flex items-center justify-center gap-2"
            :class="{
                'bg-green-600 hover:bg-green-700': form.side === 'buy',
                'bg-red-600 hover:bg-red-700': form.side === 'sell',
                'opacity-50 cursor-not-allowed': isLoading || form.price === '' || form.amount === ''
            }"
        >
            <svg 
                v-if="isLoading" 
                class="animate-spin h-4 w-4 text-white" 
                xmlns="http://www.w3.org/2000/svg" 
                fill="none" 
                viewBox="0 0 24 24"
            >
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            
            <span v-if="isLoading">
                Processing...
            </span>
            <span v-else>
                {{ form.side === 'buy' ? 'Buy' : 'Sell' }} {{ form.symbol }}
            </span>
        </button>
        
        <!-- Form note -->
        <p class="text-gray-500 text-xs mt-3 text-center">
            All fields are required
        </p>
    </div>
</template>

<style scoped>
.input { 
    @apply w-full p-3 rounded-lg bg-gray-900 text-white border border-gray-700 
           focus:border-green-500 focus:outline-none focus:ring-1 focus:ring-green-500
           disabled:opacity-50 disabled:cursor-not-allowed
           transition-colors duration-200
}

.btn { 
    @apply text-white p-3 rounded-lg font-medium transition-all duration-200
           disabled:opacity-50 disabled:cursor-not-allowed
}
</style>