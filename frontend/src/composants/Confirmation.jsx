import { useEffect, useRef, useState } from "react";
import { Alerte } from "./Alerte.jsx";

/** Fenêtre de confirmation ; se ferme elle-même quand l'action a réussi. */
export default function Confirmation({ children, libelle, danger = true, action, fermer }) {
  const dialogue = useRef(null);
  const [erreur, setErreur] = useState("");
  const [envoi, setEnvoi] = useState(false);

  useEffect(() => dialogue.current.showModal(), []);

  async function confirmer() {
    setEnvoi(true);
    try {
      await action();
      fermer();
    } catch (e) {
      setErreur(e.message);
      setEnvoi(false);
    }
  }

  return (
    <dialog ref={dialogue} onClose={fermer} aria-labelledby="titre-confirmation">
      <h2 id="titre-confirmation">Confirmation</h2>
      <p>{children}</p>
      <Alerte>{erreur}</Alerte>
      <div className="actions">
        <button type="button" className="btn" onClick={fermer}>
          Annuler
        </button>
        <button
          type="button"
          className={`btn ${danger ? "btn-danger" : "btn-orange"}`}
          disabled={envoi}
          onClick={confirmer}
        >
          {libelle}
        </button>
      </div>
    </dialog>
  );
}
