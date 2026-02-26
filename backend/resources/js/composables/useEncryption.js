import { usePage } from '@inertiajs/vue3';

export function useEncryption() {
    const page = usePage();
    const encryptionKeyBase64 = page.props.c2_encryption_key;

    /**
     * Import a base64 encoded key for use with SubtleCrypto
     */
    async function importKey(base64Key) {
        if (!base64Key) return null;
        
        try {
            const rawKey = Uint8Array.from(atob(base64Key), c => c.charCodeAt(0));
            return await window.crypto.subtle.importKey(
                "raw",
                rawKey,
                "AES-GCM",
                false,
                ["encrypt", "decrypt"]
            );
        } catch (e) {
            console.error("Failed to import encryption key:", e);
            return null;
        }
    }

    /**
     * Encrypt a plain text string
     * Returns base64 encoded (iv + ciphertext)
     */
    async function encrypt(plainText) {
        if (!encryptionKeyBase64 || !plainText) return plainText;
        
        const key = await importKey(encryptionKeyBase64);
        if (!key) return plainText;

        try {
            const iv = window.crypto.getRandomValues(new Uint8Array(12));
            const encodedText = new TextEncoder().encode(plainText);
            
            const ciphertext = await window.crypto.subtle.encrypt(
                { name: "AES-GCM", iv: iv },
                key,
                encodedText
            );

            // Combine IV and ciphertext
            const combined = new Uint8Array(iv.length + ciphertext.byteLength);
            combined.set(iv);
            combined.set(new Uint8Array(ciphertext), iv.length);

            // Convert to base64
            let binary = '';
            const bytes = combined;
            const len = bytes.byteLength;
            for (let i = 0; i < len; i++) {
                binary += String.fromCharCode(bytes[i]);
            }
            return btoa(binary);
        } catch (e) {
            console.error("Encryption failed:", e);
            return plainText;
        }
    }

    /**
     * Decrypt a base64 encoded string (iv + ciphertext)
     */
    async function decrypt(encryptedBase64) {
        if (!encryptionKeyBase64 || !encryptedBase64) return encryptedBase64;
        
        const key = await importKey(encryptionKeyBase64);
        if (!key) return encryptedBase64;

        try {
            const combined = Uint8Array.from(atob(encryptedBase64), c => c.charCodeAt(0));
            const iv = combined.slice(0, 12);
            const ciphertext = combined.slice(12);

            const decrypted = await window.crypto.subtle.decrypt(
                { name: "AES-GCM", iv: iv },
                key,
                ciphertext
            );

            return new TextDecoder().decode(decrypted);
        } catch (e) {
            console.error("Decryption failed:", e);
            return `[Decryption Error: ${e.message}]`;
        }
    }

    return {
        encrypt,
        decrypt,
        isEncryptionEnabled: !!encryptionKeyBase64
    };
}
