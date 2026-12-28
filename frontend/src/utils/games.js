import valorantLogo from '../assets/games/valorant.svg';
import fortniteLogo from '../assets/games/fortnite.svg';
import pubgLogo from '../assets/games/pubg.png';
import minecraftLogo from '../assets/games/minecraft.png';
import fivemLogo from '../assets/games/fivem.svg';

import valorantIcon from '../assets/games/icons/valorant.svg';
import fortniteIcon from '../assets/games/icons/fortnite.svg';
import pubgIcon from '../assets/games/icons/pubg.svg';
import minecraftIcon from '../assets/games/icons/minecraft.svg';
import fivemIcon from '../assets/games/icons/fivem.svg';

const GAME_LOGOS = {
  valorant: valorantLogo,
  fortnite: fortniteLogo,
  pubg: pubgLogo,
  minecraft: minecraftLogo,
  fivem: fivemLogo,
};

const GAME_ICONS = {
  valorant: valorantIcon,
  fortnite: fortniteIcon,
  pubg: pubgIcon,
  minecraft: minecraftIcon,
  fivem: fivemIcon,
};

function toKey(gameOrSlug) {
  const raw = typeof gameOrSlug === 'string' ? gameOrSlug : (gameOrSlug?.slug || gameOrSlug?.name || '');
  return raw.toString().toLowerCase().replace(/[^a-z0-9]/g, '');
}

export function getGameLogo(game) {
  const key = toKey(game);
  return GAME_LOGOS[key] || null;
}

export function getGameLogoBySlug(slug) {
  const key = toKey(slug);
  return GAME_LOGOS[key] || null;
}

export function getGameIcon(game) {
  const key = toKey(game);
  return GAME_ICONS[key] || null;
}

export function getGameIconBySlug(slug) {
  const key = toKey(slug);
  return GAME_ICONS[key] || null;
}
