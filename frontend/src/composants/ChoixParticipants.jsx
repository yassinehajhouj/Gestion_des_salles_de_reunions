import { useState } from "react";

/** Sélection multiple avec recherche. */
export default function ChoixParticipants({ utilisateurs, selection, changer }) {
  const [filtre, setFiltre] = useState("");
  const visibles = utilisateurs.filter((u) =>
    u.login.toLowerCase().includes(filtre.trim().toLowerCase()),
  );
  const basculer = (id) =>
    changer(selection.includes(id) ? selection.filter((s) => s !== id) : [...selection, id]);

  return (
    <fieldset className="participants">
      <legend>Participants ({selection.length})</legend>
      <input
        type="search"
        placeholder="Rechercher un participant"
        aria-label="Rechercher un participant"
        value={filtre}
        onChange={(e) => setFiltre(e.target.value)}
        onKeyDown={(e) => e.key === "Enter" && e.preventDefault()}
      />
      <div className="participants-liste">
        {visibles.map((u) => (
          <label key={u.id}>
            <input
              type="checkbox"
              checked={selection.includes(u.id)}
              onChange={() => basculer(u.id)}
            />
            {u.login}
          </label>
        ))}
        {visibles.length === 0 && <span className="discret">Aucun utilisateur trouvé.</span>}
      </div>
    </fieldset>
  );
}
