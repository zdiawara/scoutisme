import { Nav } from "react-bootstrap";
import { useState } from "react";
import { ScoutEffectifByRegion } from "./scouts";
import { EffectifScoutGenre } from "./scouts/EffectifScoutGenre";

enum Tab {
  effectif = "effectif",
  genre = "genre",
}

const PersonneDashbord = () => {
  const [tab, setTab] = useState<Tab>(Tab.effectif);

  return (
    <>
      <Nav variant="tabs" className="mb-3">
        <Nav.Item>
          <Nav.Link active={tab === Tab.effectif} as="button" onClick={() => setTab(Tab.effectif)}>
            Par région
          </Nav.Link>
        </Nav.Item>
        <Nav.Item>
          <Nav.Link active={tab === Tab.genre} as="button" onClick={() => setTab(Tab.genre)}>
            Par genre
          </Nav.Link>
        </Nav.Item>
      </Nav>
      {tab === Tab.effectif && <ScoutEffectifByRegion />}
      {tab === Tab.genre && <EffectifScoutGenre />}
    </>
  );
};

export default PersonneDashbord;
