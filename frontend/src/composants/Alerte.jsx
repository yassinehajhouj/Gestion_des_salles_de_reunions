import { useLocation } from "react-router-dom";

export function Alerte({ type = "erreur", children }) {
  if (!children) return null;
  return (
    <p className={`alerte alerte-${type}`} role={type === "erreur" ? "alert" : "status"}>
      {children}
    </p>
  );
}

/** Message de réussite transmis par la page précédente lors d'une redirection. */
export function MessageNavigation() {
  return <Alerte type="succes">{useLocation().state?.message}</Alerte>;
}
