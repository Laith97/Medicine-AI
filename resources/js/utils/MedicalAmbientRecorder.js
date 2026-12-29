import { v4 as uuidv4 } from 'uuid';

export class MedicalAmbientRecorder {
    constructor(config = {}) {
        this.instanceId = Math.random().toString(36).substr(2, 9);

        this.audioContext = null;
        this.mediaStream = null;
        this.websocket = null;
        this.processor = null;
        this.source = null;
        this.isRecording = false;
        this.chunkSequence = 0;
        this.reconnectAttempts = 0;
        this.maxReconnectAttempts = 5;
        this.reconnectDelay = 1000;
        this.reconnectTimer = null;
        this.isDestroyed = false;
        this.localMediaRecorder = null;
        this.recordedChunks = [];
        this.audioBlob = null;

        this.config = {
            sampleRate: 16000,
            bufferSize: 4096,
            ...config
        };

        // Extract and set callback functions from config
        this.onTranscriptUpdate = config.onTranscriptUpdate || null;
        this.onStatusChange = config.onStatusChange || null;
        this.onError = config.onError || null;
        this.sendToAssemblyAI = false;
        this.assemblySocket = null;
        this.visitId = null;
        this.authToken = null;
        this.language = 'en';
    }

    /**
     * Validates the visitId format to prevent injection attacks
     * @param {*} visitId - The visit identifier to validate
     * @returns {boolean} - True if valid, false otherwise
     */
    isValidVisitId(visitId) {
        if (!visitId || typeof visitId !== 'string') {
            return false;
        }

        // UUID format validation or numeric ID validation
        const uuidRegex = /^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i;
        const numericIdRegex = /^\d+$/;

        return uuidRegex.test(visitId) || numericIdRegex.test(visitId);
    }

    /**
     * Validates the authToken format to prevent injection attacks
     * @param {*} authToken - The authentication token to validate
     * @returns {boolean} - True if valid, false otherwise
     */
    isValidAuthToken(authToken) {
        if (!authToken || typeof authToken !== 'string') {
            return false;
        }

        // Basic JWT format validation or other token format
        const jwtRegex = /^[A-Za-z0-9-_]+\.[A-Za-z0-9-_]+\.[A-Za-z0-9-_]+$/;
        const uuidTokenRegex = /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i;
        const alphanumericRegex = /^[a-zA-Z0-9+/=]+$/;

        return jwtRegex.test(authToken) ||
            uuidTokenRegex.test(authToken) ||
            (alphanumericRegex.test(authToken) && authToken.length >= 16);
    }

    async startRecording(visitId, authToken, language = 'en', assemblyConfig = null) {
        if (this.isDestroyed) throw new Error('Recorder has been destroyed');

        // Reset destroy flag so an existing instance can be reused after cleanup
        if (!this.isValidVisitId(visitId)) {
            throw new Error('Invalid visitId provided');
        }

        if (!this.isValidAuthToken(authToken)) {
            throw new Error('Invalid authToken provided');
        }

        this.visitId = visitId;
        this.authToken = authToken;
        this.language = language;

        try {
            // 1. Get microphone
            this.mediaStream = await navigator.mediaDevices.getUserMedia({
                audio: {
                    channelCount: 1,
                    echoCancellation: true,
                    noiseSuppression: true,
                    autoGainControl: true,
                    sampleRate: this.config.sampleRate,
                    sampleSize: 16
                }
            });

            // 2. Setup direct AssemblyAI connection ONLY if config is provided (English only)
            if (assemblyConfig) {
                try {
                    await this.setupAssemblyAIConnection(assemblyConfig);
                } catch (assemblyError) {
                    console.warn('AssemblyAI streaming connection failed; using local recording with post-session processing');
                }
            }

            // 2b. Setup local recording for high-quality fallback
            this.setupLocalRecording();

            // 3. Skip WebSocket for all languages - use post-processing for speaker diarization
            if (false) { // Disabled: Always use post-processing for better speaker diarization
                try {
                    await this.connectWebSocket();
                } catch (wsError) {
                    if (!this.sendToAssemblyAI) {
                        throw wsError;
                    }
                }
            }

            // 4. Create audio processing pipeline
            await this.createAudioProcessingPipeline();

            this.isRecording = true;
            this.reconnectAttempts = 0;
            this.handleStatusChange('recording');

        } catch (error) {
            this.cleanup();
            this.handleError('Failed to start recording', error);
            throw error;
        }
    }

    stopRecording() {
        return new Promise((resolve) => {
            if (this.localMediaRecorder && this.localMediaRecorder.state !== 'inactive') {
                const originalOnStop = this.localMediaRecorder.onstop;
                this.localMediaRecorder.onstop = () => {
                    if (originalOnStop) originalOnStop();
                    resolve();
                };
                this.localMediaRecorder.stop();
            } else {
                resolve();
            }
            this.isRecording = false;
            this.handleStatusChange('stopped');
        });
    }

    destroy() {
        this.isDestroyed = true;
        if (this.reconnectTimer) {
            clearTimeout(this.reconnectTimer);
            this.reconnectTimer = null;
        }

        const finish = () => this.cleanup();
        try {
            if (this.isRecording) {
                this.stopRecording().then(finish).catch(finish);
            } else {
                finish();
            }
        } catch (error) {
            finish();
        }
    }

    async createAudioProcessingPipeline() {
        try {
            this.audioContext = new (window.AudioContext || window.webkitAudioContext)({
                sampleRate: this.config.sampleRate
            });

            if (this.audioContext.state === 'suspended') {
                await this.audioContext.resume();
            }

            this.source = this.audioContext.createMediaStreamSource(this.mediaStream);
            this.processor = this.audioContext.createScriptProcessor(this.config.bufferSize, 1, 1);

            this.processor.onaudioprocess = (e) => {
                if (!this.isRecording || this.isDestroyed) return;

                try {
                    const audioData = e.inputBuffer.getChannelData(0);
                    const pcmData = this.convertFloat32ToInt16(audioData);

                    // Send to AssemblyAI if configured
                    if (this.sendToAssemblyAI && this.assemblySocket && this.assemblySocket.readyState === WebSocket.OPEN) {
                        try {
                            const audioBuffer = new ArrayBuffer(pcmData.length * 2);
                            const view = new DataView(audioBuffer);
                            for (let i = 0; i < pcmData.length; i++) {
                                view.setInt16(i * 2, pcmData[i], true);
                            }
                            this.assemblySocket.send(audioBuffer);
                        } catch (sendError) {
                            console.error('Error sending audio chunk to transcription service');
                        }
                    }

                    // Also send to main WebSocket for processing
                    if (this.websocket && this.websocket.readyState === WebSocket.OPEN) {
                        this.websocket.send(JSON.stringify({
                            type: 'audio_chunk',
                            data: Array.from(pcmData),
                            timestamp: Date.now(),
                            sequence: this.chunkSequence
                        }));
                    }

                    this.chunkSequence++;
                } catch (error) {
                    console.error('Audio processing logic error');
                }
            };

            this.source.connect(this.processor);
            this.processor.connect(this.audioContext.destination);
        } catch (error) {
            throw new Error('Failed to create audio pipeline: ' + error.message);
        }
    }

    convertFloat32ToInt16(float32Array) {
        let l = float32Array.length;
        const buffer = new Int16Array(l);
        while (l--) {
            buffer[l] = Math.min(1, Math.max(-1, float32Array[l])) * 0x7FFF;
        }
        return buffer;
    }

    async connectWebSocket() {
        const protocol = window.location.protocol === 'https:' ? 'wss:' : 'ws:';
        const encodedVisitId = encodeURIComponent(this.visitId);
        const encodedLanguage = encodeURIComponent(this.language || 'en');
        // Keep authentication token out of URL query strings; send in initial frame
        const wsUrl = this.config.wsUrl || `${protocol}//${window.location.host}/ws/medical-audio?visit_id=${encodedVisitId}&language=${encodedLanguage}`;

        return new Promise((resolve, reject) => {
            let settled = false;
            let timeout = null;

            try {
                this.websocket = new WebSocket(wsUrl);
                this.configureWebSocketHandlers();

                timeout = setTimeout(() => {
                    if (!settled) {
                        settled = true;
                        reject(new Error('WebSocket connection timeout'));
                    }
                }, 5000);

                this.websocket.addEventListener('open', () => {
                    if (timeout) clearTimeout(timeout);
                    if (!settled) {
                        settled = true;
                        try {
                            this.websocket.send(JSON.stringify({
                                type: 'auth',
                                token: this.authToken,
                                visit_id: this.visitId,
                                language: this.language || 'en'
                            }));
                        } catch (sendError) {
                            // Server will reject unauthenticated connection if auth frame fails
                        }
                        this.handleStatusChange('connected');
                        resolve();
                    }
                }, { once: true });

                this.websocket.addEventListener('error', () => {
                    if (timeout) clearTimeout(timeout);
                    if (!settled) {
                        settled = true;
                        reject(new Error('WebSocket connection failed - falling back to browser recording'));
                    }
                }, { once: true });

                this.websocket.addEventListener('close', () => {
                    if (timeout) clearTimeout(timeout);
                    if (!settled) {
                        settled = true;
                        reject(new Error('WebSocket connection closed unexpectedly'));
                    }
                }, { once: true });
            } catch (error) {
                if (timeout) clearTimeout(timeout);
                reject(new Error('Failed to create WebSocket connection: ' + error.message));
            }
        });
    }

    configureWebSocketHandlers() {
        if (!this.websocket) return;

        this.websocket.onmessage = (event) => {
            try {
                const data = JSON.parse(event.data);

                if (data.type === 'config' && data.provider === 'assemblyai') {
                    this.setupAssemblyAIConnection(data);
                    return;
                }

                if (this.onTranscriptUpdate) {
                    // Ensure confidence is included in the data
                    if (data.type === 'transcript_update' && data.confidence === undefined) {
                        data.confidence = 0.8;
                    }
                    this.onTranscriptUpdate(data);
                }
            } catch (e) {
                console.error('Error parsing WebSocket message');
            }
        };

        this.websocket.onclose = (event) => {
            if (this.isRecording && !this.isDestroyed) {
                this.handleStatusChange('disconnected');
                this.attemptReconnect();
            }
        };

        this.websocket.onerror = () => {
            this.handleError('WebSocket error', new Error('WebSocket connection error'));
        };
    }

    handleStatusChange(status) {
        if (this.onStatusChange) {
            this.onStatusChange(status);
        }
    }

    handleError(message, error) {
        const enhancedMessage = this.getEnhancedErrorMessage(message, error);
        if (this.onError) {
            this.onError(enhancedMessage, error);
        }
    }

    getEnhancedErrorMessage(message, error) {
        let enhancedMessage = message;

        // Add specific guidance based on error type
        if (error && error.name) {
            switch (error.name) {
                case 'NotAllowedError':
                    enhancedMessage += ' - Microphone access was denied. Please grant microphone permissions in your browser settings.';
                    break;
                case 'NotFoundError':
                    enhancedMessage += ' - No microphone was found. Please connect a microphone and try again.';
                    break;
                case 'NotReadableError':
                    enhancedMessage += ' - Could not access the microphone. Another application may be using it.';
                    break;
                case 'SecurityError':
                    enhancedMessage += ' - Microphone access is blocked by security settings. Ensure you are using HTTPS.';
                    break;
                case 'AbortError':
                    enhancedMessage += ' - The recording was interrupted unexpectedly.';
                    break;
                case 'OverconstrainedError':
                    enhancedMessage += ' - The requested media constraints cannot be satisfied.';
                    break;
                default:
                    break;
            }
        }

        // Add general guidance
        if (!enhancedMessage.includes('microphone') && !enhancedMessage.includes('Microphone')) {
            enhancedMessage += ' - Check your internet connection and microphone permissions.';
        }

        return enhancedMessage;
    }

    async attemptReconnect() {
        if (this.reconnectAttempts >= this.maxReconnectAttempts || this.isDestroyed) {
            this.handleError('Max reconnection attempts reached', new Error('Connection failed'));
            return;
        }

        this.reconnectAttempts++;
        this.handleStatusChange('reconnecting');

        if (this.reconnectTimer) {
            clearTimeout(this.reconnectTimer);
        }

        this.reconnectTimer = setTimeout(async () => {
            this.reconnectTimer = null;
            if (this.isDestroyed || !this.isRecording) {
                return;
            }

            try {
                await this.connectWebSocket();
                this.reconnectAttempts = 0;
                this.handleStatusChange('reconnected');
            } catch (error) {
                if (!this.isDestroyed && this.isRecording) {
                    this.attemptReconnect();
                }
            }
        }, this.reconnectDelay * this.reconnectAttempts);
    }

    setupAssemblyAIConnection(config) {
        return new Promise((resolve, reject) => {
            try {
                this.assemblySocket = new WebSocket(config.websocket_url);

                const timeout = setTimeout(() => {
                    reject(new Error('AssemblyAI WebSocket connection timeout'));
                }, 10000);

                this.assemblySocket.onopen = () => {
                    clearTimeout(timeout);
                    this.handleStatusChange('assemblyai_connected');
                    this.sendToAssemblyAI = true;
                    resolve();
                };

                this.assemblySocket.onmessage = (event) => {
                    try {
                        const data = JSON.parse(event.data);
                        const messageType = data.type || data.message_type;

                        // 1. Handle v3 "Begin" or v2 "SessionBegins"
                        if (messageType === 'Begin' || messageType === 'SessionBegins') {
                            return;
                        }

                        // 2. Handle v3 "Turn" or v2 "PartialTranscript"/"FinalTranscript"
                        const isV3Turn = messageType === 'Turn';
                        const isV2Transcript = messageType === 'PartialTranscript' || messageType === 'FinalTranscript';

                        if (isV3Turn || isV2Transcript) {
                            const transcriptText = isV3Turn ? data.transcript : data.text;
                            const isFinal = isV3Turn ? data.end_of_turn : (messageType === 'FinalTranscript');

                            // Skip real-time transcript for Arabic as v3 doesn't support it
                            if (this.language && this.language.startsWith('ar')) {
                                return;
                            }

                            if (this.onTranscriptUpdate && transcriptText) {
                                const updateData = {
                                    type: 'transcript_update',
                                    payload: {
                                        id: isV3Turn ? `turn-${data.turn_order}` : (data.transcript_id || uuidv4()),
                                        transcript: transcriptText,
                                        is_final: isFinal,
                                        speaker_tag: data.speaker || 1,
                                        confidence: data.confidence || data.end_of_turn_confidence || 0.8,
                                        start_time: Date.now(),
                                        medical_entities: data.medical_entities || [],
                                        language_code: data.language_code || 'en',
                                        turn_order: isV3Turn ? data.turn_order : null,
                                        is_formatted: isV3Turn ? data.turn_is_formatted : false
                                    }
                                };
                                this.onTranscriptUpdate(updateData);
                            }
                        }
                    } catch (error) {
                        console.error('Error parsing transcription message');
                    }
                };

                this.assemblySocket.onclose = (event) => {
                    this.sendToAssemblyAI = false;
                    if (this.isRecording && !this.isDestroyed) {
                        this.handleStatusChange('assemblyai_disconnected');
                    }
                };

                this.assemblySocket.onerror = () => {
                    clearTimeout(timeout);
                    this.sendToAssemblyAI = false;
                    this.handleError('AssemblyAI WebSocket error', new Error('Streaming transcription connection error'));
                    reject(new Error('AssemblyAI WebSocket error'));
                };
            } catch (error) {
                reject(error);
            }
        });
    }

    setupLocalRecording() {
        try {
            // Prevent re-initialization if already recording
            if (this.localMediaRecorder && this.localMediaRecorder.state === 'recording') {
                return;
            }

            this.recordedChunks = [];

            let mimeType = 'audio/webm';
            if (!MediaRecorder.isTypeSupported(mimeType)) {
                mimeType = 'audio/mp4';
            }
            if (!MediaRecorder.isTypeSupported(mimeType)) {
                mimeType = '';
            }

            const options = mimeType ? { mimeType } : {};
            this.localMediaRecorder = new MediaRecorder(this.mediaStream, options);

            this.localMediaRecorder.ondataavailable = (event) => {
                if (event.data && event.data.size > 0) {
                    this.recordedChunks.push(event.data);
                }
            };

            this.localMediaRecorder.onstop = () => {
                this.audioBlob = new Blob(this.recordedChunks, {
                    type: this.localMediaRecorder?.mimeType || 'audio/webm'
                });

                if (window) {
                    window.audioBlob = this.audioBlob;
                }
            };

            this.localMediaRecorder.start(1000);
        } catch (error) {
            console.warn('Failed to setup local recording');
        }
    }

    getAudioBlob() {
        return this.audioBlob;
    }

    async stopRecordingAsync() {
        return new Promise((resolve) => {
            if (this.localMediaRecorder && this.localMediaRecorder.state !== 'inactive') {
                this.localMediaRecorder.onstop = () => {
                    this.audioBlob = new Blob(this.recordedChunks, {
                        type: this.localMediaRecorder.mimeType || 'audio/webm'
                    });

                    if (window) {
                        window.audioBlob = this.audioBlob;
                    }

                    this.isRecording = false;
                    this.handleStatusChange('stopped');
                    resolve(this.audioBlob);
                };
                this.localMediaRecorder.stop();
            } else {
                // Try to create blob from existing chunks
                if (this.recordedChunks && this.recordedChunks.length > 0) {
                    this.audioBlob = new Blob(this.recordedChunks, { type: 'audio/webm' });
                    if (window) {
                        window.audioBlob = this.audioBlob;
                    }
                    this.isRecording = false;
                    this.handleStatusChange('stopped');
                    resolve(this.audioBlob);
                } else {
                    this.isRecording = false;
                    this.handleStatusChange('stopped');
                    resolve(null);
                }
            }
        });
    }

    cleanup() {
        if (this.reconnectTimer) {
            clearTimeout(this.reconnectTimer);
            this.reconnectTimer = null;
        }

        // Stop media stream tracks
        if (this.mediaStream) {
            this.mediaStream.getTracks().forEach(track => track.stop());
            this.mediaStream = null;
        }

        // Disconnect audio processing
        if (this.processor) {
            try { this.processor.disconnect(); } catch (e) { /* ignore */ }
            this.processor.onaudioprocess = null;
            this.processor = null;
        }

        if (this.source) {
            try { this.source.disconnect(); } catch (e) { /* ignore */ }
            this.source = null;
        }

        if (this.audioContext && this.audioContext.state !== 'closed') {
            this.audioContext.close().catch(() => {});
            this.audioContext = null;
        }

        // Close websockets
        if (this.websocket) {
            try {
                this.websocket.onclose = null;
                this.websocket.onerror = null;
                this.websocket.close();
            } catch (e) { /* ignore */ }
            this.websocket = null;
        }

        if (this.assemblySocket) {
            try {
                this.assemblySocket.onclose = null;
                this.assemblySocket.onerror = null;
                this.assemblySocket.close();
            } catch (e) { /* ignore */ }
            this.assemblySocket = null;
        }

        // Stop MediaRecorder if active without discarding blob state
        if (this.localMediaRecorder && this.localMediaRecorder.state !== 'inactive') {
            try { this.localMediaRecorder.stop(); } catch (e) { /* ignore */ }
        }

        this.sendToAssemblyAI = false;
        this.isRecording = false;
        this.chunkSequence = 0;
    }
}
