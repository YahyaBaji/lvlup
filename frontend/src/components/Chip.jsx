import { cn } from './utils';

export function Chip({ children, className = '', variant = 'default', onClick, ...props }) {
  const variants = {
    default: 'bg-gray-800 text-gray-300',
    primary: 'bg-purple-600 text-white',
    success: 'bg-green-600 text-white',
    outline: 'border border-gray-600 text-gray-300 bg-transparent',
  };

  const classes = cn(
    'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
    variants[variant],
    onClick && 'cursor-pointer transition-colors hover:ring-2 hover:ring-purple-400 focus:outline-none focus:ring-2 focus:ring-purple-400',
    className
  );

  if (onClick) {
    return (
      <button type="button" onClick={onClick} className={classes} {...props}>
        {children}
      </button>
    );
  }

  return (
    <span className={classes} {...props}>
      {children}
    </span>
  );
}