<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Text to Speech Translator</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body
    class="min-h-screen flex flex-col lg:flex-row items-center justify-center gap-10 p-6 bg-gradient-to-br from-[#6a00b1] via-[#2b0040] to-[#0f0019] text-white font-sans relative overflow-hidden">

    <!-- Background glows -->
    <div class="absolute inset-0">
        <div class="absolute -top-40 -left-40 w-96 h-96 bg-purple-700/30 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-40 -right-40 w-96 h-96 bg-indigo-700/30 rounded-full blur-3xl"></div>
    </div>

    <!-- Translator Card -->
    <div
        class="relative bg-white/10 backdrop-blur-2xl rounded-3xl shadow-2xl p-10 w-full max-w-lg text-center border border-white/20 hover:shadow-purple-500/20 transition-all duration-300 z-10">

        <h1 class="text-4xl font-extrabold mb-6 text-indigo-300 tracking-wide animate-pulse">
            🌐 Text to Speech Translator
        </h1>

        <form id="ttsForm" class="space-y-6">
            <!-- Textarea -->
            <div>
                <textarea id="text" name="text" rows="4"
                    placeholder="Type something in English..."
                    class="w-full rounded-2xl bg-white/20 text-white placeholder-gray-300 p-4 focus:ring-2 focus:ring-indigo-400 focus:outline-none resize-none shadow-inner transition-all duration-200 hover:bg-white/25"></textarea>
            </div>

            <!-- Language Selection -->
            <div>
                <label for="languages" class="block mb-2 text-indigo-200 font-semibold text-left">🌍 Choose a Language:</label>
                <select id="languages" name="languages"
                    class="w-full bg-white/20 text-black rounded-2xl p-3 focus:ring-2 focus:ring-indigo-400 focus:outline-none transition-all duration-200 hover:bg-white/25">
                    <option value="" disabled selected>-- Select Language --</option>
                    <option value="fr">🇫🇷 French</option>
                    <option value="es">🇪🇸 Spanish</option>
                    <option value="de">🇩🇪 German</option>
                    <option value="ar">🇸🇦 Arabic</option>
                    <option value="ur">🇵🇰 Urdu</option>
                </select>
            </div>

            <!-- Submit Button -->
            <button type="submit" id="submitBtn"
                class="w-full py-3 rounded-2xl bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-purple-700 hover:to-indigo-700 transition-all duration-300 font-bold text-lg shadow-lg hover:shadow-purple-500/30 transform hover:scale-[1.02]">
                ⚡ Translate & Speak
            </button>
        </form>

        <!-- Result / Audio -->
        <div id="result" class="mt-6 text-gray-200 text-lg font-medium italic"></div>
        <audio id="audioPlayer" controls
            class="mt-4 mx-auto hidden rounded-lg shadow-lg bg-white/10 backdrop-blur-md w-full"></audio>
    </div>

    <!-- History Section -->
    <div
        id="history"
        class="bg-white/10 backdrop-blur-2xl border border-white/20 rounded-3xl p-6 w-full max-w-md shadow-xl relative overflow-hidden z-10">
        <h2 class="text-2xl font-bold text-indigo-300 mb-4 flex items-center gap-2">
            🕓 Translation History
        </h2>
        <div id="historyList"
            class="space-y-3 text-left text-sm text-gray-200 max-h-[400px] overflow-y-auto scrollbar-thin scrollbar-thumb-purple-600 scrollbar-track-transparent pr-2">
        </div>
    </div>

    <script>
        document.getElementById('ttsForm').addEventListener('submit', async (e) => {
            e.preventDefault();

            const text = document.getElementById('text').value.trim();
            const selectedLang = document.getElementById('languages').value;
            const resultDiv = document.getElementById('result');
            const audioPlayer = document.getElementById('audioPlayer');
            const submitBtn = document.getElementById('submitBtn');

            // Reset UI
            resultDiv.innerHTML = "";
            audioPlayer.classList.add('hidden');

            // Validation
            if (!text) {
                showMessage("⚠️ Please enter some text to translate.", "error");
                return;
            }
            if (!selectedLang) {
                showMessage("⚠️ Please select a language.", "error");
                return;
            }

            // Loading state
            submitBtn.disabled = true;
            submitBtn.innerText = "Processing...";
            showMessage("⏳ Translating and generating speech...", "info");

            try {
                const response = await fetch('/translate-and-speak', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        text,
                        languages: [selectedLang]
                    })
                });

                if (!response.ok) {
                    throw new Error(`Server returned ${response.status}`);
                }

                const data = await response.json();

                if (data.audio_url) {
                    showMessage("✅ Translation ready! Click play below 👇", "success");
                    audioPlayer.src = data.audio_url;
                    audioPlayer.classList.remove('hidden');
                    audioPlayer.play();
                    loadHistory();
                } else {
                    showMessage("❌ Could not generate audio. Please try again later.", "error");
                }

            } catch (error) {
                console.error("API Error:", error);
                showMessage("⚠️ Something went wrong. Please check your internet or try again later.", "error");
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerText = "⚡ Translate & Speak";
            }
        });

        function showMessage(message, type) {
            const resultDiv = document.getElementById('result');
            let colorClass = "";

            switch (type) {
                case "success":
                    colorClass = "text-green-400";
                    break;
                case "error":
                    colorClass = "text-red-400";
                    break;
                case "info":
                    colorClass = "text-yellow-300";
                    break;
                default:
                    colorClass = "text-gray-200";
            }

            resultDiv.innerHTML = `<p class="mt-4 font-semibold ${colorClass}">${message}</p>`;
        }

        async function loadHistory() {
            try {
                const res = await fetch('/tts-history');
                const data = await res.json();
                const list = document.getElementById('historyList');

                if (!data || data.length === 0) {
                    list.innerHTML = `<p class="text-gray-400 italic">No translation history yet.</p>`;
                    return;
                }

                list.innerHTML = data.map(item => `
          <div class="bg-white/10 hover:bg-white/20 transition p-4 rounded-xl border border-white/10">
            <p class="text-sm text-indigo-200"><strong>Input:</strong> ${item.input_text}</p>
            <p class="text-sm text-gray-300 mt-1"><strong>Translated (${item.language}):</strong> ${item.translated_text}</p>
            ${item.audio_url ? `<audio controls class="mt-2 w-full rounded-lg" src="${item.audio_url}"></audio>` : ''}
            <p class="text-xs text-gray-400 mt-1">${new Date(item.created_at).toLocaleString()}</p>
          </div>
        `).join('');
            } catch {
                document.getElementById('historyList').innerHTML = `<p class="text-gray-400 italic">⚠️ Unable to load history.</p>`;
            }
        }

        loadHistory();
    </script>
</body>

</html>