<script setup>
import { Head, useForm } from '@inertiajs/vue3';

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post('/login');
};
</script>

<template>
    <Head title="C2 Access" />

    <div class="terminal-container">
        <div class="scanline"></div>
        <div class="login-box">
            <h1 class="glitch" data-text="SYSTEM ACCESS">SYSTEM ACCESS</h1>
            
            <form @submit.prevent="submit">
                <div class="input-group">
                    <label>UID:</label>
                    <input type="email" v-model="form.email" class="terminal-input" placeholder="user@corp.net" required autofocus autocomplete="username" />
                </div>
                
                <div class="input-group">
                    <label>KEY:</label>
                    <input type="password" v-model="form.password" class="terminal-input" required autocomplete="current-password" />
                </div>

                <div class="status-message" v-if="form.errors.email">
                    [ERROR] {{ form.errors.email }}
                </div>

                <button type="submit" class="terminal-btn" :disabled="form.processing">
                    [ {{ form.processing ? 'DECRYPTING...' : 'INITIATE_SESSION' }} ]
                </button>
            </form>
        </div>
    </div>
</template>

<style scoped>
/* Cyberpunk / Terminal Aesthetics */
@import url('https://fonts.googleapis.com/css2?family=VT323&display=swap');

.terminal-container {
    background-color: #050505;
    color: #00ff00;
    font-family: 'VT323', monospace;
    height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    overflow: hidden;
    position: relative;
    /* CRT Effect Overlay */
    background: radial-gradient(circle, rgba(16, 30, 20, 1) 0%, rgba(0, 0, 0, 1) 100%);
}

.login-box {
    border: 2px solid #00ff00;
    padding: 2rem;
    width: 400px;
    box-shadow: 0 0 10px #00ff00;
    background: rgba(0, 20, 0, 0.8);
    position: relative;
    z-index: 2;
}

h1 {
    text-align: center;
    font-size: 3rem;
    margin-bottom: 2rem;
    text-transform: uppercase;
    text-shadow: 2px 2px #ff00ff;
}

.input-group {
    margin-bottom: 1.5rem;
}

label {
    display: block;
    font-size: 1.5rem;
    margin-bottom: 0.5rem;
}

.terminal-input {
    width: 100%;
    background: #000;
    border: 1px solid #00ff00;
    color: #00ff00;
    padding: 0.5rem;
    font-family: 'VT323', monospace;
    font-size: 1.2rem;
    outline: none;
}

.terminal-input:focus {
    box-shadow: 0 0 5px #00ff00;
}

.terminal-btn {
    width: 100%;
    background: transparent;
    border: 1px solid #00ff00;
    color: #00ff00;
    padding: 1rem;
    font-family: 'VT323', monospace;
    font-size: 1.5rem;
    cursor: pointer;
    transition: all 0.3s;
    text-transform: uppercase;
}

.terminal-btn:hover {
    background: #00ff00;
    color: #000;
}

.status-message {
    color: #ff0000;
    margin-bottom: 1rem;
    border: 1px solid #ff0000;
    padding: 0.5rem;
}

/* CRT Scanline */
.scanline {
    width: 100%;
    height: 100px;
    z-index: 10;
    background: linear-gradient(0deg, rgba(0,0,0,0) 0%, rgba(255, 255, 255, 0.2) 50%, rgba(0,0,0,0) 100%);
    opacity: 0.1;
    position: absolute;
    bottom: 100%;
    animation: scanline 10s linear infinite;
    pointer-events: none;
}

@keyframes scanline {
    0% { bottom: 100%; }
    80% { bottom: 100%; }
    100% { bottom: -100px; }
}
</style>
