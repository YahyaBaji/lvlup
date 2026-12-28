import cyber from '../assets/avatars/cyber.svg';
import warrior from '../assets/avatars/warrior.svg';
import mage from '../assets/avatars/mage.svg';
import ranger from '../assets/avatars/ranger.svg';
import pilot from '../assets/avatars/pilot.svg';
import nova from '../assets/avatars/nova.svg';
import robot from '../assets/avatars/robot.svg';

export const AVATARS = [
  { key: 'cyber', label: 'Vortex', src: cyber },
  { key: 'warrior', label: 'Ryker', src: warrior },
  { key: 'mage', label: 'Frostbyte', src: mage },
  { key: 'ranger', label: 'Shadowfox', src: ranger },
  { key: 'pilot', label: 'Blaze', src: pilot },
  { key: 'nova', label: 'Astra', src: nova },
  { key: 'robot', label: 'Titan', src: robot },
];

const AVATAR_MAP = Object.fromEntries(AVATARS.map((a) => [a.key, a.src]));

// Backward compat for older stored values
const LEGACY = { default: cyber, tank: warrior, rogue: nova };

export function getAvatarSrc(key) {
  if (!key) return cyber;
  return AVATAR_MAP[key] || LEGACY[key] || cyber;
}

export function getAvatarLabel(key) {
  const found = AVATARS.find((a) => a.key === key);
  if (found) return found.label;
  if (key === 'default') return 'Vortex';
  if (key === 'tank') return 'Ryker';
  if (key === 'rogue') return 'Astra';
  return key || 'Vortex';
}

export const DEFAULT_AVATAR = 'cyber';
