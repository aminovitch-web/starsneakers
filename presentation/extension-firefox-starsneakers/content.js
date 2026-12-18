const demoPlayers = {
  malik: {
    firstName: 'Malik', lastName: 'Diarra', team: 'San Antonio Spurs',
    name: 'Orbit 01 — Malik Diarra', brand: 'Star Sneakers', size: '45',
    color: 'Vert pétrole, crème et cuivre', condition: 'excellent', price: '109.90', stock: '50',
    description: 'Concept original de basketball en mesh vert pétrole, renforts crème et détails cuivre. Joueur et campagne fictifs.',
    portrait: 'images/portrait-malik-diarra.png', ad: 'images/pub-malik-diarra.png', shoe: 'images/sneaker-malik-diarra.png',
  },
  theo: {
    firstName: 'Théo', lastName: 'Mbala', team: 'Oklahoma City Thunder',
    name: 'Ember 02 — Théo Mbala', brand: 'Star Sneakers', size: '46',
    color: 'Orange brûlé et anthracite', condition: 'excellent', price: '104.90', stock: '50',
    description: 'Concept original de basketball en mesh orange brûlé, renforts anthracite et semelle translucide. Joueur et campagne fictifs.',
    portrait: 'images/portrait-theo-mbala.png', ad: 'images/pub-theo-mbala.png', shoe: 'images/sneaker-theo-mbala.png',
  },
  yanis: {
    firstName: 'Yanis', lastName: 'Traoré', team: 'Los Angeles Lakers',
    name: 'Crown 03 — Yanis Traoré', brand: 'Star Sneakers', size: '45',
    color: 'Violet, or et blanc', condition: 'excellent', price: '114.90', stock: '50',
    description: 'Concept original de basketball en maille violette, renforts dorés et semelle blanche. Joueur et campagne fictifs.',
    portrait: 'images/portrait-yanis-traore.png', ad: 'images/pub-yanis-traore.png', shoe: 'images/sneaker-yanis-traore.png',
  },
};

function setValue(selector, value, eventName = 'input') {
  const field = document.querySelector(selector);
  if (!field) throw new Error(`Champ introuvable : ${selector}`);
  field.value = value;
  field.dispatchEvent(new Event(eventName, { bubbles: true }));
  field.dispatchEvent(new Event('change', { bubbles: true }));
}

async function setImage(selector, extensionPath) {
  const input = document.querySelector(selector);
  if (!input || input.type !== 'file') throw new Error(`Champ image introuvable : ${selector}`);

  const response = await fetch(browser.runtime.getURL(extensionPath));
  if (!response.ok) throw new Error(`Image inaccessible : ${extensionPath}`);
  const blob = await response.blob();
  const filename = extensionPath.split('/').pop();
  const file = new File([blob], filename, { type: blob.type || 'image/png' });
  const transfer = new DataTransfer();
  transfer.items.add(file);
  input.files = transfer.files;
  input.dispatchEvent(new Event('input', { bubbles: true }));
  input.dispatchEvent(new Event('change', { bubbles: true }));
}

browser.runtime.onMessage.addListener(async (message) => {
  if (message?.type !== 'starsneakers-fill-form') return;
  const player = demoPlayers[message.player];
  if (!player) return;

  try {
    if (!document.querySelector('#player_id') || !document.querySelector('#product_image')) {
      throw new Error('Ouvre d’abord la page « Ajouter un joueur et son produit ».');
    }

    setValue('#player_id', '', 'change');
    setValue('#first_name', player.firstName);
    setValue('#last_name', player.lastName);
    const teamOption = [...document.querySelectorAll('#team_id option')]
      .find((option) => option.textContent.trim() === player.team);
    if (!teamOption) throw new Error(`Équipe absente de la liste : ${player.team}`);
    setValue('#team_id', teamOption.value, 'change');

    await setImage('#player_image', player.portrait);
    await setImage('#player_image_pub', player.ad);
    setValue('#name', player.name);
    setValue('#brand', player.brand);
    setValue('#size', player.size);
    setValue('#color', player.color);
    setValue('#condition', player.condition, 'change');
    setValue('#price', player.price);
    setValue('#stock', player.stock);
    setValue('#description', player.description);
    await setImage('#product_image', player.shoe);

    window.alert(`Formulaire rempli pour ${player.firstName} ${player.lastName}. Vérifie les informations, puis clique toi-même sur « Ajouter la sneaker ».`);
  } catch (error) {
    window.alert(`Star Sneakers : ${error.message}`);
  }
});
