import { createRoot } from "react-dom/client";
import { BrowserRouter } from "react-router-dom";
import App from "./App.jsx";
import { FournisseurSession } from "./session.jsx";
import "./styles.css";

createRoot(document.getElementById("root")).render(
  <BrowserRouter>
    <FournisseurSession>
      <App />
    </FournisseurSession>
  </BrowserRouter>,
);
