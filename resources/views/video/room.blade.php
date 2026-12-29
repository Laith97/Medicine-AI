@extends('master')

@section('title', 'Video Consultation')

@push('styles')
<style>
    body { margin: 0; padding: 0; overflow: hidden; height: 100vh; }
    #video-container { position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: #1a1a1a; z-index: 9999; }
    #video-container iframe { width: 100% !important; height: 100% !important; }
</style>
@endpush

@section('content')
<div id="video-container"></div>
@endsection

@push('scripts')
<script crossorigin src="https://unpkg.com/@daily-co/daily-js"></script>
<script>
    const roomUrl = @json($roomUrl);
    const meetingToken = @json($meetingToken);

    const container = document.getElementById('video-container');
    const callFrame = window.DailyIframe.createFrame(container, {
        showLeaveButton: true,
        iframeStyle: {
            position: 'fixed',
            width: '100vw',
            height: '100vh',
            border: '0',
            top: '0',
            left: '0',
            minHeight: '100vh'
        }
    });

    const joinOptions = meetingToken ? { url: roomUrl, token: meetingToken } : { url: roomUrl };

    callFrame.join(joinOptions)
        .catch(error => {
            console.error('Failed to join video call:', error);
            container.textContent = '';

            const wrapper = document.createElement('div');
            wrapper.style.cssText = 'display:flex;align-items:center;justify-content:center;min-height:100vh;height:100vh;background:#1a1a1a;color:white;flex-direction:column;padding:20px;box-sizing:border-box;';

            const heading = document.createElement('h2');
            heading.textContent = 'Unable to Join Video Call';

            const message = document.createElement('p');
            message.textContent = 'Network connectivity issue. Please check your internet connection.';

            const detail = document.createElement('p');
            detail.style.cssText = 'color:#888;font-size:14px;';
            detail.textContent = 'Error: ' + (error?.errorMsg || error?.message || 'Unknown error');

            const retryBtn = document.createElement('button');
            retryBtn.textContent = 'Retry';
            retryBtn.style.cssText = 'margin-top:20px;padding:10px 20px;background:#007bff;color:white;border:none;border-radius:5px;cursor:pointer;';
            retryBtn.addEventListener('click', () => location.reload());

            wrapper.append(heading, message, detail, retryBtn);
            container.appendChild(wrapper);
        });
</script>
@endpush
