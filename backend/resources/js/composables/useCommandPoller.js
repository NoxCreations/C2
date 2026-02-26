/**
 * Cancellable command result poller with exponential backoff.
 *
 * Each call to useCommandPoller() creates an INDEPENDENT instance — multiple
 * components can poll simultaneously without interfering with each other.
 *
 * Solves the 429 Too Many Requests problem by:
 *  - Exponential backoff: 500ms → 750ms → 1.1s → ... capped at 5s
 *  - Generation counter: navigating / cancelling immediately stops the old poll
 *  - Extra 3s cooldown when a 429 is actually received
 */
import { ref } from 'vue';
import axios from 'axios';

export function useCommandPoller() {
    let generation = 0;
    const polling = ref(false);

    /**
     * Start polling for a command result. Cancels any previous poll from this instance.
     *
     * @param {number|string} commandId
     * @param {Object}   opts
     * @param {Function} opts.onComplete      Called with the resolved command object (output already decrypted)
     * @param {Function} [opts.onError]       Called with an error message string
     * @param {Function} [opts.decrypt]       Async fn(ciphertext) → plaintext; only invoked when cmd.is_encrypted
     * @param {number}   [opts.maxAttempts]   Default 30 (~1 min with backoff)
     */
    const poll = (commandId, { onComplete, onError, decrypt = null, maxAttempts = 30 } = {}) => {
        const gen = ++generation;
        polling.value = true;

        const attempt = (n) => {
            // Stale check — another poll was started or cancel() was called
            if (generation !== gen) { polling.value = false; return; }

            if (n >= maxAttempts) {
                polling.value = false;
                onError?.('Timeout: the agent did not respond in time.');
                return;
            }

            // Backoff: 500ms, 750ms, 1125ms, 1687ms … capped at 5s
            const delay = Math.min(500 * Math.pow(1.5, n), 5000);

            setTimeout(async () => {
                if (generation !== gen) { polling.value = false; return; }

                try {
                    const res = await axios.get(`/api/c2/commands/${commandId}`);
                    if (generation !== gen) { polling.value = false; return; }

                    const cmd = res.data?.command;
                    if (!cmd) { attempt(n + 1); return; }

                    if (cmd.status === 'executed' || cmd.status === 'failed') {
                        polling.value = false;
                        let output = cmd.output ?? '';

                        // Decrypt only when the server flagged the output as encrypted
                        if (cmd.status === 'executed' && cmd.is_encrypted && decrypt) {
                            try {
                                const dec = await decrypt(output);
                                if (typeof dec === 'string' && dec.startsWith('[Decryption Error')) {
                                    throw new Error(dec);
                                }
                                output = dec;
                            } catch (e) {
                                polling.value = false;
                                onError?.(`Decryption failed: ${e.message}`);
                                return;
                            }
                        }

                        onComplete?.({ ...cmd, output });
                    } else {
                        // Still pending/sent — keep polling
                        attempt(n + 1);
                    }
                } catch (err) {
                    if (generation !== gen) { polling.value = false; return; }
                    // Give extra breathing room on 429
                    const extra = err.response?.status === 429 ? 3000 : 0;
                    setTimeout(() => attempt(n + 1), extra);
                }
            }, delay);
        };

        attempt(0);
    };

    /** Stop the current in-flight poll immediately. Safe to call multiple times. */
    const cancel = () => {
        generation++;
        polling.value = false;
    };

    return { poll, cancel, polling };
}
