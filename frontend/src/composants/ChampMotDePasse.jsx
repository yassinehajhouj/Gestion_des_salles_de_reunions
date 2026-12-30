import { useId, useState } from "react";

export default function ChampMotDePasse({ libelle, ...attributs }) {
  const id = useId();
  const [visible, setVisible] = useState(false);
  return (
    <div className="champ">
      <label htmlFor={id}>{libelle}</label>
      <div className="champ-mot-de-passe">
        <input id={id} type={visible ? "text" : "password"} required {...attributs} />
        <button type="button" aria-pressed={visible} onClick={() => setVisible(!visible)}>
          {visible ? "Masquer" : "Afficher"}
        </button>
      </div>
    </div>
  );
}
