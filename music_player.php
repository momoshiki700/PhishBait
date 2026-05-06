<!-- 🎵 music_player.php -->
<audio id="quizMusic" loop>
  <source src="assets/music/quiz_bg.mp3" type="audio/mpeg">
  Your browser does not support the audio element.
</audio>

<!-- 🎚️ Toggle Music Button -->
<button id="toggleMusic" class="btn btn-music">
  🎵 Play Music
</button>

<style>
  .btn-music {
    position: fixed;
    bottom: 25px;
    right: 25px;
    z-index: 9999;
    background: linear-gradient(90deg, #0077b6, #00b4d8);
    color: #fff;
    border: none;
    border-radius: 50px;
    padding: 8px 18px;
    font-weight: 600;
    box-shadow: 0 3px 8px rgba(0,0,0,0.3);
    transition: all 0.3s ease;
    font-size: 14px;
  }
  .btn-music:hover {
    background: linear-gradient(90deg, #00b4d8, #0077b6);
    transform: translateY(-2px);
  }
</style>

<script>
document.addEventListener("DOMContentLoaded", function() {
  const music = document.getElementById("quizMusic");
  const toggleBtn = document.getElementById("toggleMusic");
  let isPlaying = false;
  let fadeInterval;

  // ✅ Fade-in function
  function fadeIn(audio, duration = 2000) {
    clearInterval(fadeInterval);
    audio.volume = 0;
    const step = 0.05 / (duration / 100);
    fadeInterval = setInterval(() => {
      if (audio.volume < 1) audio.volume = Math.min(audio.volume + step, 1);
      else clearInterval(fadeInterval);
    }, 100);
    audio.play();
  }

  // ✅ Fade-out function
  function fadeOut(audio, duration = 1500) {
    clearInterval(fadeInterval);
    const step = 0.05 / (duration / 100);
    fadeInterval = setInterval(() => {
      if (audio.volume > 0.05) audio.volume = Math.max(audio.volume - step, 0);
      else {
        clearInterval(fadeInterval);
        audio.pause();
        audio.currentTime = 0;
      }
    }, 100);
  }

  // ✅ Autoplay after user click (required by browsers)
  const enableAutoplay = () => {
    if (!isPlaying) {
      fadeIn(music);
      isPlaying = true;
      toggleBtn.innerHTML = "🔇 Pause Music";
    }
    document.removeEventListener("click", enableAutoplay);
  };
  document.addEventListener("click", enableAutoplay);

  // ✅ Toggle music manually
  toggleBtn.addEventListener("click", () => {
    if (!isPlaying) {
      fadeIn(music);
      isPlaying = true;
      toggleBtn.innerHTML = "🔇 Pause Music";
    } else {
      fadeOut(music);
      isPlaying = false;
      toggleBtn.innerHTML = "🎵 Play Music";
    }
  });
});
</script>
