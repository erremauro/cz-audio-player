(function () {
  'use strict';

  function formatTime(seconds) {
    if (!Number.isFinite(seconds) || seconds < 0) {
      return '00:00';
    }

    var minutes = Math.floor(seconds / 60);
    var secs = Math.floor(seconds - minutes * 60);

    var minutesStr = minutes < 10 ? '0' + minutes : String(minutes);
    var secondsStr = secs < 10 ? '0' + secs : String(secs);

    return minutesStr + ':' + secondsStr;
  }

  function updateProgressVisual(slider, currentTime, duration) {
    var safeDuration = Number.isFinite(duration) && duration > 0 ? duration : 0;
    var safeCurrent = Number.isFinite(currentTime) ? currentTime : 0;
    var percentage = safeDuration > 0 ? (safeCurrent / safeDuration) * 100 : 0;
    slider.style.setProperty('--cz-progress', percentage + '%');
  }

  function initPlayer(wrapper) {
    var audio = wrapper.querySelector('.cz-sutra-audio');
    var toggle = wrapper.querySelector('.cz-audio-player__toggle');
    var stop = wrapper.querySelector('.cz-audio-player__stop');
    var slider = wrapper.querySelector('.cz-audio-progress__slider');
    var elapsed = wrapper.querySelector('.cz-audio-progress__elapsed');
    var duration = wrapper.querySelector('.cz-audio-progress__duration');
    var playIcon = wrapper.querySelector('.cz-audio-player__icon[data-icon="play"]');
    var pauseIcon = wrapper.querySelector('.cz-audio-player__icon[data-icon="pause"]');

    if (!audio || !toggle || !stop || !slider || !elapsed || !duration || !playIcon || !pauseIcon) {
      return;
    }

    var strings = window.czAudioPlayerStrings || {};
    var labelPlay = strings.playAudio || 'Riproduci audio completo';
    var labelPause = strings.pauseAudio || 'Metti in pausa';
    var labelResume = strings.resumeAudio || 'Riprendi audio';

    function setToggleState(isPlaying) {
      playIcon.hidden = isPlaying;
      pauseIcon.hidden = !isPlaying;

      var hasStarted = audio.currentTime > 0;
      var label = isPlaying ? labelPause : (hasStarted ? labelResume : labelPlay);
      toggle.setAttribute('aria-label', label);
      toggle.setAttribute('title', label);

      var sr = toggle.querySelector('.cz-sr-only');
      if (sr) {
        sr.textContent = label;
      }

      stop.disabled = !isPlaying && audio.currentTime <= 0;
    }

    function syncTime() {
      var current = Number.isFinite(audio.currentTime) ? audio.currentTime : 0;
      var total = Number.isFinite(audio.duration) ? audio.duration : 0;

      slider.max = total > 0 ? String(total) : '0';
      slider.value = String(Math.min(current, total || current));
      elapsed.textContent = formatTime(current);
      duration.textContent = formatTime(total);
      updateProgressVisual(slider, current, total);
    }

    toggle.addEventListener('click', function () {
      if (audio.paused) {
        audio.play();
      } else {
        audio.pause();
      }
    });

    stop.addEventListener('click', function () {
      audio.pause();
      audio.currentTime = 0;
      syncTime();
      setToggleState(false);
    });

    slider.addEventListener('input', function () {
      var next = parseFloat(slider.value);
      if (Number.isFinite(next)) {
        audio.currentTime = next;
      }
      syncTime();
    });

    audio.addEventListener('loadedmetadata', syncTime);
    audio.addEventListener('timeupdate', syncTime);
    audio.addEventListener('seeked', syncTime);
    audio.addEventListener('play', function () { setToggleState(true); });
    audio.addEventListener('pause', function () { setToggleState(false); });
    audio.addEventListener('ended', function () {
      setToggleState(false);
      syncTime();
    });

    syncTime();
    setToggleState(false);
  }

  document.addEventListener('DOMContentLoaded', function () {
    var wrappers = document.querySelectorAll('[data-cz-audio-player]');
    for (var i = 0; i < wrappers.length; i += 1) {
      initPlayer(wrappers[i]);
    }
  });
})();
