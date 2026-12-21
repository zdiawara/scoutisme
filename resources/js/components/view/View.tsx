/* eslint-disable react-refresh/only-export-components */
import { FC, ReactNode } from "react";
import { Badge, ListGroup } from "react-bootstrap";

type EmptyProps = {
  label?: string;
};
const Empty: FC<EmptyProps> = ({ label = "-" }) => {
  return <span className="fw-semibold fs-10 fst-italic">{label}</span>;
};

type ItemProps = {
  children?: ReactNode;
  label?: string;
};
const Item: FC<ItemProps> = ({ label, children }) => {
  return (
    <>
      {label && <div className="text-muted text-uppercase fs-6 m-0 mb-1">{label} </div>}
      {children === undefined || children === null || children === "" ? (
        <Empty />
      ) : (
        <div className="m-0 text-black fw-semibold">{children}</div>
      )}
    </>
  );
};

type HeaderProps = {
  icon?: string;
  label: string;
  description?: string;
  className?: string;
  right?: ReactNode;
};
const Header: FC<HeaderProps> = ({ label, description, icon, right, className = "shadow-sm p-2" }) => {
  return (
    <div className={`d-flex flex-column flex-sm-row align-items-start gap-2 text-primary ${className}`}>
      <div className="d-flex align-items-start flex-grow-1">
        {icon && <i className={`me-1 fs-3 ${icon}`}></i>}
        <div>
          <div className="fs-3 text-black fw-semibold text-break">{label}</div>
          {description && <div className="text-black">{description}</div>}
        </div>
      </div>
      {right && (
        <div className="d-flex flex-wrap gap-2 ms-sm-auto align-self-start">
          {right}
        </div>
      )}
    </div>
  );
};

type EtatProps = {
  value: string;
};
const Etat: FC<EtatProps> = ({ value }) => {
  const isActive = value === "1";
  return <Badge bg={isActive ? "success" : "danger"}>{isActive ? "Actif" : "Inactif"}</Badge>;
};

type ToolbarProps = {
  icon?: ReactNode;
  label?: string;
  right?: ReactNode;
  children?: ReactNode;
};
const Toolbar: FC<ToolbarProps> = ({ label, children, icon, right }) => {
  return (
    <ListGroup.Item className="d-flex flex-wrap align-items-center gap-2 bg-gray-100">
      {(label || icon) && (
        <div>
          {icon}
          <span className="fs-5">{label}</span>
        </div>
      )}
      {children}
      {right && <div className="ms-sm-auto d-block align-self-start">{right}</div>}
    </ListGroup.Item>
  );
};

export const View = {
  Item,
  Header,
  Etat,
  Empty,
  Toolbar,
};
