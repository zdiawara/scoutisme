import { FC, ReactNode } from "react";
import { Button } from "react-bootstrap";
import * as Icon from "react-bootstrap-icons";
import { useNavigate } from "react-router-dom";

type HeaderProps = {
  title?: string;
  showBack?: boolean;
  right?: ReactNode;
};

export const Header: FC<HeaderProps> = ({ title, right, showBack = true }) => {
  const navigate = useNavigate();
  return (
    <div className="d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center gap-2 mt-4">
      <div className="d-flex align-items-center gap-2">
        {showBack && (
          <Button
            variant="default"
            className="bg-white"
            onClick={() => {
              navigate(-1);
            }}
          >
            <Icon.ArrowLeft />
          </Button>
        )}
        {title && <h3 className="mb-0 text-black text-break">{title}</h3>}
      </div>
      {right && <div className="d-flex flex-wrap gap-2 ms-sm-auto">{right}</div>}
    </div>
  );
};
