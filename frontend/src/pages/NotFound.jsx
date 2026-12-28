import { useNavigate } from 'react-router-dom';
import { Link } from 'react-router-dom';
import { ArrowRight } from 'lucide-react';

export default function NotFound() {
  const navigate = useNavigate();

  return (
    <div className="min-h-screen bg-gray-900 flex flex-col items-center justify-center px-4 text-center">
      <div className="w-20 h-20 bg-gray-800 rounded-full flex items-center justify-center mb-6">
        <span className="text-3xl">🎮</span>
      </div>
      <h1 className="text-3xl font-bold text-white mb-2">Page Not Found</h1>
      <p className="text-gray-400 mb-8">The page you're looking for doesn't exist.</p>
      <Link to="/" className="bg-purple-600 hover:bg-purple-500 text-white px-6 py-3 rounded-lg font-medium inline-flex items-center gap-2">
        Go Home <ArrowRight className="w-4 h-4" />
      </Link>
    </div>
  );
}