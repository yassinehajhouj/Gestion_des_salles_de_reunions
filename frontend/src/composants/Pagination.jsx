export default function Pagination({ total, taille, page, allerPage }) {
  const nombre = Math.ceil(total / taille);
  if (nombre < 2) return null;
  return (
    <nav className="pagination" aria-label="Pagination">
      {Array.from({ length: nombre }, (_, i) => i + 1).map((numero) => (
        <button
          key={numero}
          type="button"
          aria-current={numero === page ? "page" : undefined}
          onClick={() => allerPage(numero)}
        >
          {numero}
        </button>
      ))}
    </nav>
  );
}
