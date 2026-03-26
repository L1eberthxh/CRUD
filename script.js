// const getBtn = document.getElementById('get-cat');
// const statusEl = document.getElementById('cat-status');
// const image = document.getElementById('cat-image');

// async function loadRandomCat() {
//     statusEl.textContent = 'поиск...';

//     const response = await fetch('https://api.thecatapi.com/v1/images/search');

//     const data = await response.json();

//     const imageUrl = data[0].url;

//     image.src = imageUrl;
//     statusEl.textContent = 'результат';
// }

// getBtn.addEventListener('click', loadRandomCat);